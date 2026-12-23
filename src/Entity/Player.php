<?php

namespace App\Entity;

use App\DataClass\PlayerClass;
use App\DataClass\Rules;
use App\DataClass\WowIcons;
use App\Repository\PlayerRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Ignore;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: PlayerRepository::class)]
#[UniqueEntity(fields: ['username'], message: 'Ce nom d\'utilisateur est déjà pris.')]
class Player implements UserInterface, PasswordAuthenticatedUserInterface, GameAwareInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private ?string $username = null;

    #[ORM\Column]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $name = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $race = null;

    /** Which of the two race icons (WowIcons::race), picked by the player or the MJ */
    #[ORM\Column(type: 'smallint', options: ['default' => 1])]
    private int $raceVariant = 1;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $class = null;

    #[ORM\Column(nullable: true)]
    private ?int $PV = null;

    #[ORM\Column(nullable: true)]
    private ?int $PCM = null;

    #[ORM\Column(nullable: true)]
    private ?int $PC = null;

    #[ORM\Column(nullable: true)]
    private ?int $PMM = null;

    #[ORM\Column(nullable: true)]
    private ?int $PM = null;

    #[ORM\Column(nullable: true)]
    private ?int $PD = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $lore = null;



    #[ORM\Column(length: 255, nullable: true)]
    private ?string $dmg_dice = null;

    #[ORM\Column(nullable: true)]
    private ?int $dmg_fixed = null;

    #[ORM\Column(nullable: true)]
    private ?int $intel = null;

    #[ORM\Column(nullable: true)]
    private ?int $strength = null;

    #[ORM\Column(nullable: true)]
    private ?int $social = null;

    #[ORM\Column(nullable: true)]
    private ?int $perception = null;

    #[ORM\Column(nullable: true)]
    private ?int $speed = null;

    #[ORM\ManyToOne(inversedBy: 'players')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Game $game = null;


    #[ORM\Column(length: 255, nullable: true)]
    private ?string $spec = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $job = null;

    /** Declared dead by the MJ: out of fights and chat, everything grey */
    #[ORM\Column(options: ['default' => false])]
    private bool $dead = false;

    public function isDead(): bool
    {
        return $this->dead;
    }

    public function setDead(bool $dead): static
    {
        $this->dead = $dead;
        return $this;
    }

    /** @var Collection<int, Ability> */
    #[ORM\OneToMany(targetEntity: Ability::class, mappedBy: 'player')]
    #[ORM\OrderBy(['id' => \SortDirection::Ascending])]
    #[Ignore]
    private Collection $abilities;

    /** @var Collection<int, ActiveEffect> */
    #[ORM\OneToMany(targetEntity: ActiveEffect::class, mappedBy: 'player')]
    #[ORM\OrderBy(['id' => \SortDirection::Ascending])]
    #[Ignore]
    private Collection $effects;

    /** @var Collection<int, Combatant> only read for the states of fights, see getPVM() */
    #[ORM\OneToMany(targetEntity: Combatant::class, mappedBy: 'player')]
    #[Ignore]
    private Collection $combatants;

    public function addCombatant(Combatant $combatant): void
    {
        $this->combatants->add($combatant);
    }

    /** @return ActiveEffect[] buffs and curses, the pending ones too */
    #[Ignore]
    public function getEffects(): array
    {
        return $this->effects->toArray();
    }

    public function addEffect(ActiveEffect $effect): void
    {
        $this->effects->add($effect);
    }

    public function removeEffect(ActiveEffect $effect): void
    {
        $this->effects->removeElement($effect);
    }

    /** @return Ability[] lines of one type (Ability::TYPES), the base ones (the 1d6 basic attack, Rules::baseGrant) first */
    public function getAbilities(string $type): array
    {
        $lines = array_values($this->abilities->filter(fn (Ability $a) => $a->getType() === $type)->toArray());
        $base = Rules::of($this->game)->baseGrant($this);
        usort($lines, fn (Ability $a, Ability $b) => !\in_array($a->getRef(), $base, true) <=> !\in_array($b->getRef(), $base, true));
        return $lines;
    }

    /** @return Ability[] */
    #[Ignore]
    public function getAllAbilities(): array
    {
        return $this->abilities->toArray();
    }

    public function addAbility(Ability $ability): void
    {
        $this->abilities->add($ability);
    }

    public function removeAbility(Ability $ability): void
    {
        $this->abilities->removeElement($ability);
    }

    /** The rules of the character's game (Rules::of) */
    #[Ignore]
    public function getRules(): Rules
    {
        return Rules::of($this->game);
    }

    /** Level choices left (data/rules/, made on the sheet through App\Service\Progression::pick) */
    #[Ignore]
    public function getOpenSlots(): array
    {
        return Rules::of($this->game)->openSlots($this);
    }

    /** @return array<string, mixed> slot id (Rules::slots) => what was picked: an option (ability key or stat gains) or the shared points */
    #[Ignore]
    public function getPicks(): array
    {
        return $this->picks;
    }

    /** Choices the player has to make on their sheet (creation points waiting for the MJ don't count) */
    #[Ignore]
    public function getWaitingChoices(): int
    {
        return \count(array_filter($this->getOpenSlots(), fn (array $slot) => 'creation' !== $slot['kind'] || !$slot['pending']));
    }

    /** @return array|null creation points waiting for the MJ */
    #[Ignore]
    public function getPendingCreation(): ?array
    {
        $creation = $this->picks['creation'] ?? null;
        return $creation && !$creation['ok'] ? $creation : null;
    }

    public function setPick(string $slot, mixed $value): void
    {
        $this->picks[$slot] = $value;
    }

    public function removePick(string $slot): void
    {
        unset($this->picks[$slot]);
    }

    /** d100 test stats => label (App\Controller\RollController); active effects already move the stats themselves */
    public const TEST_STATS = ['strength' => 'Force', 'intel' => 'Intelligence', 'social' => 'Social', 'perception' => 'Perception'];

    /** Personal notebook, only its owner reads it */
    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::TEXT, nullable: true)]
    #[Ignore]
    private ?string $notes = null;

    /** Last /api/version poll: "connected" on the MJ dashboard */
    #[ORM\Column(nullable: true)]
    #[Ignore]
    private ?\DateTimeImmutable $lastSeenAt = null;

    /** Level choices made, see getPicks() */
    #[ORM\Column(type: Types::JSON)]
    #[Ignore]
    private array $picks = [];

    /** Personal gold; the group's gold is Inventory::money */
    #[ORM\Column(options: ['default' => 0])]
    private int $gold = 0;

    public function __construct() {
        $this->abilities = new ArrayCollection();
        $this->effects = new ArrayCollection();
        $this->combatants = new ArrayCollection();
        $this->picks = ['creation' => null]; // creation points to share (App\DataClass\Rules::gives)
        PlayerClass::setDefaultStats($this);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /** The class must be playable by the race, the spec must be one of the class (data/rules/) */
    #[Assert\Callback]
    public function validateWow(ExecutionContextInterface $context): void
    {
        if (!Rules::of($this->game)->isValid($this->race, $this->class, $this->spec)) {
            $context->buildViolation('Combinaison race / classe / spécialisation impossible.')->atPath('class')->addViolation();
        }
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getRace(): ?string
    {
        return $this->race;
    }

    public function setRace(?string $race): self
    {
        $this->race = $race;

        return $this;
    }

    public function getClass(): ?string
    {
        return $this->class;
    }

    public function setClass(?string $class): self
    {
        $this->class = $class;

        return $this;
    }

    /** A gain on a stat of Rules::STATS. On a maximum it raises the current value as much, a loss never leaves more than the new maximum */
    public function gain(string $stat, int $delta): void
    {
        if (!$delta) {
            return;
        }
        if ('PVM' !== $stat) { // computed (getPVM): only the current PV follow
            $this->{'set' . ucfirst($stat)}(($this->{'get' . ucfirst($stat)}() ?? 0) + $delta);
        }
        if ($current = Rules::CURRENT[$stat] ?? null) {
            $this->{'set' . $current}(min(($this->{'get' . $current}() ?? 0) + max($delta, 0), $this->{'get' . $stat}()));
        }
    }

    /**
     * Never stored nor typed: what the rules give (race, class, spec, levels, level choices), plus the active effects
     * and the states of the running fight. So it can't drift from the character.
     */
    public function getPVM(): int
    {
        $max = Rules::of($this->game)->givesTo($this)['stats']['PVM'];
        foreach ($this->effects as $effect) {
            $max += $effect->isActive() ? $effect->getGains()['stats']['PVM'] ?? 0 : 0;
        }
        foreach ($this->combatants as $combatant) {
            $max += $combatant->getStatGain('PVM');
        }

        return max(0, $max);
    }

    /** Never above the max, which is computed and can drop on its own */
    public function getPV(): ?int
    {
        return null === $this->PV ? null : min($this->PV, $this->getPVM());
    }

    public function setPV(int $PV): self
    {
        $this->PV = $PV;

        return $this;
    }

    public function getPCM(): ?int
    {
        return $this->PCM;
    }

    public function setPCM(int $PCM): self
    {
        $this->PCM = $PCM;

        return $this;
    }

    public function getPC(): ?int
    {
        return $this->PC;
    }

    public function setPC(?int $PC): self
    {
        $this->PC = $PC;

        return $this;
    }

    public function getPMM(): ?int
    {
        return $this->PMM;
    }

    public function setPMM(int $PMM): self
    {
        $this->PMM = $PMM;

        return $this;
    }

    public function getPM(): ?int
    {
        return $this->PM;
    }

    public function setPM(?int $PM): self
    {
        $this->PM = $PM;

        return $this;
    }

    public function getPD(): ?int
    {
        return $this->PD;
    }

    public function setPD(int $PD): self
    {
        $this->PD = $PD;

        return $this;
    }

    /** The character's picture everywhere (sheet, map, fight, chat): spec, else class, else race icon (WowIcons) */
    public function getPortrait(): string
    {
        return WowIcons::path(WowIcons::main($this->race, $this->class, $this->spec, $this->raceVariant));
    }

    public function getRaceIcon(): ?string
    {
        return ($icon = WowIcons::race($this->race, $this->raceVariant)) ? WowIcons::path($icon) : null;
    }

    public function getRaceVariant(): int
    {
        return $this->raceVariant;
    }

    public function setRaceVariant(?int $raceVariant): self
    {
        $this->raceVariant = 2 === $raceVariant ? 2 : 1;

        return $this;
    }

    public function getClassIcon(): ?string
    {
        return ($icon = WowIcons::class($this->class)) ? WowIcons::path($icon) : null;
    }

    /** The sheet's select and the MJ's requests (ChangeRequest::FIELDS) work on this number, WowIcons::jobId */
    /** null without a job: 0 matches no option of the select, the live refresh blanked it (assets/js/ajax.js) */
    public function getJobId(): ?int
    {
        return WowIcons::jobId($this->job) ?: null;
    }

    public function setJobId(?int $id): static
    {
        $this->job = WowIcons::jobName((int) $id);
        return $this;
    }

    public function getJobIcon(): ?string
    {
        return ($icon = WowIcons::job($this->job)) ? WowIcons::path($icon) : null;
    }

    public function getSpecIcon(): ?string
    {
        return ($icon = WowIcons::spec($this->class, $this->spec)) ? WowIcons::path($icon) : null;
    }

    public function getClassColor(): string
    {
        return WowIcons::COLORS[$this->class ?? ''] ?? '#d4a24c';
    }

    /** Point de destin: one per character, spent to escape death (ApiController::destiny), given back by the MJ */
    public function hasDestiny(): bool
    {
        return ($this->PD ?? 0) > 0;
    }

    /** @return array<string, array{label: string, target: int}> d100 tests of the character */
    public function getTests(): array
    {
        $tests = [];
        foreach (self::TEST_STATS as $stat => $label) {
            $tests[$stat] = ['label' => $label, 'target' => (int) $this->{'get' . ucfirst($stat)}()];
        }
        return $tests;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): self
    {
        $this->notes = $notes;
        return $this;
    }

    public function getLastSeenAt(): ?\DateTimeImmutable
    {
        return $this->lastSeenAt;
    }

    public function isOnline(): bool
    {
        return $this->lastSeenAt && time() - $this->lastSeenAt->getTimestamp() < 60;
    }

    public function getGold(): int
    {
        return $this->gold;
    }

    public function setGold(int $gold): self
    {
        $this->gold = max(0, $gold);
        return $this;
    }

    public function getLore(): ?string
    {
        return $this->lore;
    }

    public function setLore(?string $lore): self
    {
        $this->lore = $lore;

        return $this;
    }

    /**
     * Damage rolled from the sheet: the character's own, moved by the active effects (Rules::DAMAGE).
     * @return array{dice: int, fixed: int, formula: string} formula for App\Service\DiceRoller
     */
    public function getDamage(): array
    {
        $dice = (int) ($this->dmg_dice ?: 1);
        $fixed = $this->dmg_fixed ?? 0;
        foreach ($this->effects as $effect) {
            if ($effect->isActive()) {
                $dice += $effect->getGains()['stats']['dmgDice'] ?? 0;
                $fixed += $effect->getGains()['stats']['dmgFixed'] ?? 0;
            }
        }
        $dice = max(0, min(50, $dice)); // DiceRoller: at most 50, and no "0d6"

        return ['dice' => $dice, 'fixed' => $fixed, 'formula' => $dice ? $dice . 'd6' . sprintf('%+d', $fixed) : (string) $fixed];
    }

    public function getDmgDice(): ?string
    {
        return $this->dmg_dice;
    }

    public function setDmgDice(string $dmg_dice): self
    {
        $this->dmg_dice = $dmg_dice;

        return $this;
    }

    public function getDmgFixed(): ?int
    {
        return $this->dmg_fixed;
    }

    public function setDmgFixed(int $dmg_fixed): self
    {
        $this->dmg_fixed = $dmg_fixed;

        return $this;
    }

    public function getIntel(): ?int
    {
        return $this->intel;
    }

    public function setIntel(int $intel): self
    {
        $this->intel = $intel;

        return $this;
    }

    public function getStrength(): ?int
    {
        return $this->strength;
    }

    public function setStrength(int $strength): self
    {
        $this->strength = $strength;

        return $this;
    }

    public function getSocial(): ?int
    {
        return $this->social;
    }

    public function setSocial(int $social): self
    {
        $this->social = $social;

        return $this;
    }

    public function getPerception(): ?int
    {
        return $this->perception;
    }

    public function setPerception(int $perception): self
    {
        $this->perception = $perception;

        return $this;
    }

    public function getSpeed(): ?int
    {
        return $this->speed;
    }

    public function setSpeed(int $speed): self
    {
        $this->speed = $speed;

        return $this;
    }

    #[Ignore]
    public function getGame(): ?Game
    {
        return $this->game;
    }

    public function setGame(?Game $game): self
    {
        $this->game = $game;

        return $this;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): self
    {
        $this->username = $username;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    #[Ignore]
    public function getUserIdentifier(): string
    {
        return (string) $this->username;
    }

    /**
     * @see UserInterface
     */
    #[Ignore]
    public function getRoles(): array
    {
        $roles = $this->roles;
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    public function setRoles(array $roles): self
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    #[Ignore]
    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;

        return $this;
    }

    /**
     * @see UserInterface
     */
    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // No sensitive temporary data stored on the user.
    }


    public function getSpec(): ?string
    {
        return $this->spec;
    }

    public function setSpec(?string $spec): static
    {
        $this->spec = $spec;

        return $this;
    }

    public function getJob(): ?string
    {
        return $this->job;
    }

    public function setJob(?string $job): static
    {
        $this->job = $job;

        return $this;
    }
}
