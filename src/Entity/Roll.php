<?php

namespace App\Entity;

use App\Repository\RollRepository;
use Doctrine\ORM\Mapping as ORM;

/** A dice roll made by the server (App\Service\DiceRoller), shared with the whole table unless hidden (MJ only). */
#[ORM\Entity(repositoryClass: RollRepository::class)]
#[ORM\Index(columns: ['created_at'])]
class Roll implements GameAwareInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Player $player;

    #[ORM\Column(length: 40)]
    private string $formula;

    #[ORM\Column(length: 60, nullable: true)]
    private ?string $label;

    #[ORM\Column]
    private int $total;

    /** DiceRoller groups: sign, count, faces, values, kept */
    #[ORM\Column]
    private array $detail;

    /** d100 test: success when total <= target */
    #[ORM\Column(nullable: true)]
    private ?int $target;

    #[ORM\Column]
    private bool $hidden;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(Player $player, array $result, ?string $label = null, ?int $target = null, bool $hidden = false)
    {
        $this->player = $player;
        $this->formula = $result['formula'];
        $this->total = $result['total'];
        $this->detail = $result['groups'];
        $this->label = $label !== null ? mb_substr($label, 0, 60) : null;
        $this->target = $target;
        $this->hidden = $hidden;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getPlayer(): Player { return $this->player; }
    public function getGame(): ?Game { return $this->player->getGame(); }
    public function getFormula(): string { return $this->formula; }
    public function getLabel(): ?string { return $this->label; }
    public function getTotal(): int { return $this->total; }
    public function getDetail(): array { return $this->detail; }
    public function getTarget(): ?int { return $this->target; }
    public function isHidden(): bool { return $this->hidden; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    /** For d100 rolls: critical on 1-5 / 96-100, otherwise against the target. Null when there is nothing to judge. */
    public function getOutcome(): ?string
    {
        if ($this->formula !== '1d100') {
            return null;
        }
        if ($this->total <= 5) {
            return 'Réussite critique';
        }
        if ($this->total >= 96) {
            return 'Échec critique';
        }
        if ($this->target === null) {
            return null;
        }
        return $this->total <= $this->target ? 'Réussite' : 'Échec';
    }

    public function isSuccess(): ?bool
    {
        $outcome = $this->getOutcome();
        return $outcome === null ? null : str_starts_with($outcome, 'Réussite');
    }

    /** Notation for dice-box-threejs with the server values: "2d6+1d4@3,5,2" */
    /** Dice the 3D box (dice-box-threejs) can draw */
    public const DICE_3D = [2, 4, 6, 8, 10, 12, 20, 100];

    /**
     * What the 3D dice replay, e.g. "2d6@3,5". The box's d100 is a tens die only (00-90): a d100 is drawn as tens + units d10,
     * like at a real table (41 = 40 + 1, 100 = 00 + 0). Dice it can't draw are left out; '' when none is left.
     */
    public function getNotation(): string
    {
        $dice = [];
        $values = [];
        foreach ($this->detail as $group) {
            if (!\in_array($group['faces'], self::DICE_3D, true)) {
                continue;
            }
            if (100 === $group['faces']) {
                $dice[] = $group['count'] . 'd100+' . $group['count'] . 'd10';
                array_push($values, ...array_map(fn (int $v) => intdiv($v % 100, 10) * 10, $group['values']));
                array_push($values, ...array_map(fn (int $v) => $v % 10, $group['values']));
                continue;
            }
            $dice[] = $group['count'] . 'd' . $group['faces'];
            array_push($values, ...$group['values']);
        }
        return $dice ? implode('+', $dice) . '@' . implode(',', $values) : '';
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'player' => $this->player->getUsername(),
            'formula' => $this->formula,
            'label' => $this->label,
            'total' => $this->total,
            'target' => $this->target,
            'outcome' => $this->getOutcome(),
            'success' => $this->isSuccess(),
            'hidden' => $this->hidden,
            'notation' => $this->getNotation(),
        ];
    }
}
