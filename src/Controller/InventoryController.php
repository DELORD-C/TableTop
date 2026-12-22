<?php

namespace App\Controller;

use App\Entity\Game;
use App\Entity\Inventory\Category;
use App\Entity\Inventory\Item;
use App\Entity\Player;
use App\Entity\ChangeRequest;
use App\Entity\Draw;
use App\Repository\ChangeRequestRepository;
use App\Repository\PlayerRepository;
use App\Service\ChangeRequests;
use App\Service\Draws;
use App\Security\GameVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Group bag + one bag per character (Item::owner), gold for each. The MJ sees and edits every bag,
 * a player only the group bag and their own; they can still give an item to another character.
 * A player's gains (new item, more of one, more gold) wait for the MJ (App\Service\ChangeRequests), losses apply at once.
 * Page: templates/inventory.html.twig, actions through data-action (assets/js/fight.js) and live refresh.
 */
#[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
#[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
class InventoryController extends AbstractController
{
    public function __construct(
        private readonly PlayerRepository $players,
        private readonly ChangeRequests $changes,
        private readonly ChangeRequestRepository $requests,
    ) {}

    #[Route('/inventory', name: 'app_game_inventory', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $game = $this->game();
        $characters = array_values(array_filter(
            $this->players->findBy(['game' => $game], ['username' => \SortDirection::Ascending]),
            fn (Player $p) => !\in_array('ROLE_MJ', $p->getRoles(), true),
        ));

        // ?bag=group | player id; a player opens their own bag by default and can't open the others'
        $mj = $this->isGranted('ROLE_MJ');
        $bag = $request->query->get('bag', $mj ? 'group' : (string) $this->getUser()->getId());
        $owner = null;
        foreach ($characters as $character) {
            if ((string) $character->getId() === $bag && ($mj || $character === $this->getUser())) {
                $owner = $character;
            }
        }

        $counts = []; // stacks per bag, shown on the tabs
        foreach ($game->getInventory()->getCategories() as $category) {
            foreach ($category->getItems() as $item) {
                $key = $item->getOwner()?->getId() ?? 'group';
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }
        }

        return $this->render('inventory.html.twig', [
            'inventory' => $game->getInventory(),
            'counts' => $counts,
            'characters' => $characters,
            'bags' => $mj ? $characters : [$this->getUser()],
            'owner' => $owner,
            'pending' => $this->pending($game),
        ]);
    }

    #[Route('/api/category/create', methods: ['POST'])]
    public function createCategory(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $category = new Category($this->text($request, 'name'));
        $category->setInventory($this->game()->getInventory());
        $em->persist($category);
        $em->flush();
        return $this->json(true);
    }

    #[Route('/api/category/{category}/update', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'category')]
    public function updateCategory(Category $category, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $category->setName($this->text($request, 'name'));
        $em->flush();
        return $this->json(true);
    }

    #[Route('/api/category/{category}/delete', methods: ['POST'])]
    #[IsGranted('ROLE_MJ')] // shared by every bag: a player would delete the others' items
    #[IsGranted(GameVoter::EDIT, 'category')]
    public function deleteCategory(Category $category, EntityManagerInterface $em): JsonResponse
    {
        $em->remove($category);
        $em->flush();
        return $this->json(true);
    }

    /** "name" may start with a quantity: "3 torches", "3x torches" */
    #[Route('/api/category/{category}/item', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'category')]
    public function createItem(Category $category, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $name = $this->text($request, 'name');
        $count = 1;
        if (preg_match('/^(\d{1,4})\s*x?\s+(\S.*)$/iu', $name, $m)) {
            [, $count, $name] = $m;
            $count = max(1, (int) $count);
        }
        $item = new Item($name);
        $item->setCount($count);
        $item->setCategory($category);
        $item->setOwner($this->bag($request->getPayload()->getString('owner')));
        if (!$this->isGranted('ROLE_MJ')) {
            $item->setPending(true)->setCount(0); // shown greyed until the MJ approves
        }
        $em->persist($item);
        $em->flush();
        if ($item->isPending()) {
            $this->changes->changeItem($this->getUser(), $item, $count);
            $em->flush();
        }
        return $this->json(true);
    }

    /** Any of name, description, category (id), count (absolute) or delta (relative) */
    #[Route('/api/item/{item}/update', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'item')]
    public function updateItem(Item $item, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $payload = $request->getPayload();
        if ($payload->has('name')) {
            $item->setName($this->text($request, 'name'));
        }
        if ($payload->has('description')) {
            $item->setDescription(trim($payload->getString('description')) ?: null);
        }
        if ($payload->has('category')) { // drag & drop to another category of the same inventory
            $category = $em->find(Category::class, $payload->getInt('category'));
            if (!$category || $category->getInventory() !== $item->getCategory()->getInventory()) {
                throw new BadRequestHttpException('Unknown category');
            }
            $item->setCategory($category);
        }
        if ($payload->has('count') || $payload->has('delta')) {
            $base = $this->changes->expected($this->getUser(), 'item:' . $item->getId()) ?? $item->getCount();
            $count = max(0, $payload->has('count') ? $payload->getInt('count') : $base + $payload->getInt('delta'));
            $item->isPending() && !$count && !$this->isGranted('ROLE_MJ')
                ? $em->remove($item) // a new item taken back to 0: request withdrawn with it
                : $this->changes->changeItem($this->getUser(), $item, $count);
        }
        $em->flush();
        return $this->json(true);
    }

    /** Moves the stack (or `count` of it) to another bag ("owner": player id, empty for the group) */
    #[Route('/api/item/{item}/give', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'item')]
    public function giveItem(Item $item, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $owner = $this->character($request->getPayload()->getString('owner')); // any character: giving is allowed
        $count = $request->getPayload()->getInt('count', $item->getCount());
        if ($item->isPending()) {
            throw new BadRequestHttpException('Item waiting for the MJ');
        }

        if ($count > 0 && $count < $item->getCount()) {
            $item->setCount($item->getCount() - $count);
            $item = (new Item($item->getName()))
                ->setCategory($item->getCategory())
                ->setDescription($item->getDescription())
                ->setCount($count);
            $em->persist($item);
        }
        $item->setOwner($owner);
        $em->flush();
        return $this->json(true);
    }

    #[Route('/api/item/{item}/delete', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'item')]
    public function deleteItem(Item $item, EntityManagerInterface $em): JsonResponse
    {
        $em->remove($item);
        $em->flush();
        return $this->json(true);
    }

    /** Gold of a bag: "owner" (player id, empty for the group) and "value" */
    #[Route('/api/gold', methods: ['POST'])]
    public function gold(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $value = max(0, $request->getPayload()->getInt('value'));
        $owner = $this->bag($request->getPayload()->getString('owner'));
        $owner
            ? $this->changes->change($owner, 'gold', $value, true)
            : $this->changes->change($this->getUser(), ChangeRequest::GROUP_GOLD, $value, true);
        $em->flush();
        return $this->json(true);
    }

    /** A drawn loot (App\Service\Draws) sent by its chooser, or the MJ, to a bag: "owner" (player id, empty for the group) */
    #[Route('/api/draw/{draw}/place', methods: ['POST'])]
    #[IsGranted(GameVoter::VIEW, 'draw')]
    public function placeDraw(Draw $draw, Request $request, Draws $draws, EntityManagerInterface $em): JsonResponse
    {
        if (!$draw->isPending() || ($draw->getChooser() !== $this->getUser() && !$this->isGranted('ROLE_MJ'))) {
            throw $this->createAccessDeniedException();
        }
        $draws->place($draw, $this->character($request->getPayload()->getString('owner')));
        $em->flush();
        return $this->json(true);
    }

    /** A bag the user may fill: the group, their own, any for the MJ */
    private function bag(string $id): ?Player
    {
        $owner = $this->character($id);
        if ($owner && $owner !== $this->getUser() && !$this->isGranted('ROLE_MJ')) {
            throw $this->createAccessDeniedException();
        }
        return $owner;
    }

    /** @return array<string, ChangeRequest> pending gains by field ("item:id", "groupGold", "gold:<player id>") */
    private function pending(Game $game): array
    {
        $pending = [];
        foreach ($this->requests->findForGame($game) as $request) {
            $field = $request->getField();
            $pending['gold' === $field ? 'gold:' . $request->getPlayer()->getId() : $field] = $request;
        }
        return $pending;
    }

    private function character(string $id): ?Player
    {
        if ('' === $id) {
            return null;
        }
        $player = $this->players->find((int) $id);
        if (!$player || $player->getGame() !== $this->game()) {
            throw new BadRequestHttpException('Unknown character');
        }
        return $player;
    }

    private function game(): Game
    {
        return $this->getUser()->getGame();
    }

    private function text(Request $request, string $key): string
    {
        $value = trim($request->getPayload()->getString($key));
        if ('' === $value) {
            throw new BadRequestHttpException('Empty ' . $key);
        }
        return mb_substr($value, 0, 255);
    }
}
