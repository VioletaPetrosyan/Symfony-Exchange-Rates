<?php

namespace App\Entity;

use App\Repository\CurrencyRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CurrencyRepository::class)]
#[ORM\Table(name: 'currencies')]
#[ORM\HasLifecycleCallbacks]
class Currency
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\Column(length: 10, unique: true)]
    private string $code;

    #[ORM\Column(length: 10, unique: true)]
    private string $charCode;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(type: Types::INTEGER)]
    private int $nominal;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $isEnabledForImport = true;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $isEnabledForWidget = true;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    /** @var Collection<int, CurrencyRate> */
    #[ORM\OneToMany(targetEntity: CurrencyRate::class, mappedBy: 'currency', cascade: ['persist', 'remove'])]
    private Collection $rates;

    public function __construct()
    {
        $this->rates = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): self
    {
        $this->code = $code;
        return $this;
    }

    public function getCharCode(): string
    {
        return $this->charCode;
    }

    public function setCharCode(string $charCode): self
    {
        $this->charCode = $charCode;
        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getNominal(): int
    {
        return $this->nominal;
    }

    public function setNominal(int $nominal): self
    {
        $this->nominal = $nominal;
        return $this;
    }

    public function isEnabledForImport(): bool
    {
        return $this->isEnabledForImport;
    }

    public function setIsEnabledForImport(bool $isEnabledForImport): self
    {
        $this->isEnabledForImport = $isEnabledForImport;
        return $this;
    }

    public function isEnabledForWidget(): bool
    {
        return $this->isEnabledForWidget;
    }

    public function setIsEnabledForWidget(bool $isEnabledForWidget): self
    {
        $this->isEnabledForWidget = $isEnabledForWidget;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /** @return Collection<int, CurrencyRate> */
    public function getRates(): Collection
    {
        return $this->rates;
    }
}
