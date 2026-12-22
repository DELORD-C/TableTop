<?php

namespace App\Entity;

use App\Repository\EncounterRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A fight. At most one per game is running (endedAt null): see EncounterRepository::findRunning().
 * Turn logic lives in App\Service\EncounterManager.
 */
#[ORM\Entity(repositoryClass: EncounterRepository::class)]
class Encounter implements GameAwareInterface
{
    private const LOG_SIZE = 500;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Game $game = null;

    #[ORM\Column(length: 255)]
    private string $name;

    /** 0 until the first turn is played. */
    #[ORM\Column]
    private int $round = 0;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Combatant $current = null;

    /** @var Collection<int, Combatant> */
    #[ORM\OneToMany(targetEntity: Combatant::class, mappedBy: 'encounter', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => \SortDirection::Ascending, 'id' => \SortDirection::Ascending])]
    private Collection $combatants;

    /** Newest first: [{at: 'H:i', text: string, public?: ?string, hp?: [combatant id, delta]}], see addLog(). */
    #[ORM\Column(type: Types::JSON)]
    private array $log = [];

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $endedAt = null;

    public function __construct(Game $game, string $name)
    {
        $this->game = $game;
        $this->name = $name;
        $this->combatants = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getGame(): ?Game { return $this->game; }
    public function getName(): string { return $this->name; }
    public function getRound(): int { return $this->round; }
    public function setRound(int $round): void { $this->round = $round; }
    public function getCurrent(): ?Combatant { return $this->current; }
    public function setCurrent(?Combatant $current): void { $this->current = $current; }
    public function getLog(): array { return $this->log; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
    public function getEndedAt(): ?\DateTimeImmutable { return $this->endedAt; }
    public function end(): void
    {
        $this->endedAt = new \DateTimeImmutable();
        $this->game->setAmbiance('chill');
    }

    /** @return Collection<int, Combatant> */
    public function getCombatants(): Collection { return $this->combatants; }

    public function addCombatant(Combatant $combatant): void
    {
        $this->combatants->add($combatant);
    }

    public function removeCombatant(Combatant $combatant): void
    {
        if ($this->current === $combatant) {
            $this->current = null;
        }
        $this->combatants->removeElement($combatant);
    }

    public function hasPlayer(Player $player): bool
    {
        return $this->combatants->exists(fn ($k, Combatant $c) => $c->getPlayer() === $player);
    }

    /** The log as players read it: their version of each entry, MJ-only ones left out. */
    public function getPublicLog(): array
    {
        $log = [];
        foreach ($this->log as $entry) {
            $text = \array_key_exists('public', $entry) ? $entry['public'] : $entry['text'];
            if (null !== $text) {
                $log[] = ['at' => $entry['at'], 'text' => $text];
            }
        }
        return $log;
    }

    /**
     * HP change already applied to $combatant. Back-to-back changes on the same combatant
     * (spamming +1) are summed into one line; a net 0 drops the line.
     */
    public function logHp(Combatant $combatant, int $delta): void
    {
        if (($this->log[0]['hp'][0] ?? null) === $combatant->getId()) {
            $delta += array_shift($this->log)['hp'][1];
        }
        if (!$delta) {
            return;
        }
        $text = sprintf('%s : %s%d PV', $combatant->getName(), $delta > 0 ? '+' : '', $delta);
        // players read a PNJ's health state, never its numbers
        $this->addLog(sprintf('%s (%d/%d)', $text, $combatant->getHp(), $combatant->getHpMax()), match (true) {
            $combatant->isHidden() => null,
            $combatant->isPlayer() => '',
            default => $text . ' (' . $combatant->getHealthState() . ')',
        });
        $this->log[0]['hp'] = [$combatant->getId(), $delta];
    }

    /**
     * $public: what players read instead of $text, null to hide the entry from them
     * (hidden combatant, PNJ HP numbers, library draw). Left out: same text for everyone.
     */
    public function addLog(string $text, ?string $public = ''): void
    {
        $entry = ['at' => (new \DateTimeImmutable())->format('H:i'), 'text' => $text];
        if ('' !== $public) {
            $entry['public'] = $public;
        }
        array_unshift($this->log, $entry);
        $this->log = \array_slice($this->log, 0, self::LOG_SIZE);
    }
}
