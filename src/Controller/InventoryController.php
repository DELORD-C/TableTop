<?php

namespace App\Controller;

use App\Entity\Game;
use App\Entity\Inventory\Category;
use App\Entity\Inventory\Item;
use App\Entity\Player;
use App\Repository\PlayerRepository;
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
 * Group bag + one bag per character (Item::owner), gold for each. Everyone at the table can edit every bag.
 * Page: templates/inventory.html.twig, actions through data-action (assets/js/fight.js) and live refresh.
 */
#[IsGranted('IS_AUTHENTICATED_REMEMBERED')]
#[IsCsrfTokenValid('api', tokenKey: 'X-CSRF-Token', methods: ['POST'], tokenSource: IsCsrfTokenValid::SOURCE_HEADER)]
class InventoryController extends AbstractController
{
    public function __construct(private readonly PlayerRepository $players) {}

    #[Route('/inventory', name: 'app_game_inventory', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $game = $this->game();
        $characters = array_values(array_filter(
            $this->players->findBy(['game' => $game], ['username' => 'ASC']),
            fn (Player $p) => !\in_array('ROLE_MJ', $p->getRoles(), true),
        ));

        // ?bag=group | player id; a player opens their own bag by default
        $bag = $request->query->get('bag', $this->isGranted('ROLE_MJ') ? 'group' : (string) $this->getUser()->getId());
        $owner = null;
        foreach ($characters as $character) {
            if ((string) $character->getId() === $bag) {
                $owner = $character;
            }
        }

        return $this->render('inventory.html.twig', [
            'inventory' => $game->getInventory(),
            'characters' => $characters,
            'owner' => $owner,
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
    #[IsGranted(GameVoter::EDIT, 'category')]
    public function deleteCategory(Category $category, EntityManagerInterface $em): JsonResponse
    {
        $em->remove($category);
        $em->flush();
        return $this->json(true);
    }

    #[Route('/api/category/{category}/item', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'category')]
    public function createItem(Category $category, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $item = new Item($this->text($request, 'name'));
        $item->setCategory($category);
        $item->setOwner($this->character($request->getPayload()->getString('owner')));
        $em->persist($item);
        $em->flush();
        return $this->json(true);
    }

    /** Any of name, description, count (absolute) or delta (relative) */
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
        if ($payload->has('count')) {
            $item->setCount(max(0, $payload->getInt('count')));
        }
        if ($payload->has('delta')) {
            $item->setCount(max(0, $item->getCount() + $payload->getInt('delta')));
        }
        $em->flush();
        return $this->json(true);
    }

    /** Moves the stack (or `count` of it) to another bag ("owner": player id, empty for the group) */
    #[Route('/api/item/{item}/give', methods: ['POST'])]
    #[IsGranted(GameVoter::EDIT, 'item')]
    public function giveItem(Item $item, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $owner = $this->character($request->getPayload()->getString('owner'));
        $count = $request->getPayload()->getInt('count', $item->getCount());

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
        $owner = $this->character($request->getPayload()->getString('owner'));
        $owner ? $owner->setGold($value) : $this->game()->getInventory()->setMoney($value);
        $em->flush();
        return $this->json(true);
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
