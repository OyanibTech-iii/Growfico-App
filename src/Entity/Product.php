<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 200)]
    private ?string $name = null;

    #[ORM\Column(length: 255)]
    private ?string $description = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private ?string $price = null;

    #[ORM\Column(length: 255)]
    private ?bool $isAvailable = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    // ADD THIS: Stock relationship
    #[ORM\ManyToOne(targetEntity: Stock::class, inversedBy: 'products')]
    #[ORM\JoinColumn(name: 'stock_id', referencedColumnName: 'id', nullable: true)]
    private ?Stock $stock = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;
        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(string $price): static
    {
        $this->price = $price;
        return $this;
    }

    public function isAvailable(): ?bool
    {
        return $this->isAvailable;
    }

    public function setIsAvailable(bool $isAvailable): static
    {
        $this->isAvailable = $isAvailable;
        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;
        return $this;
    }

    /**
     * Return a web-accessible path for the product image or an absolute URL.
     * - If the stored image value is an absolute URL (http/https) it is returned as-is.
     * - If it's a filename, the method returns the relative path inside public/ (uploads/products/).
     */
    public function getImagePath(): ?string
    {
        if (null === $this->image || '' === $this->image) {
            return null;
        }

        // If the image value is already an absolute URL, return it unchanged
        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }

        // Otherwise assume it's a filename stored in public/uploads/images/
        return 'uploads/images/' . $this->image;
    }

    public function getStock(): ?Stock
    {
        return $this->stock;
    }

    public function setStock(?Stock $stock): static
    {
        $this->stock = $stock;
        return $this;
    }

    /**
     * Get current stock quantity
     */
    public function getCurrentStockQuantity(): int
    {
        return $this->stock ? $this->stock->getQuantity() : 0;
    }

    /**
     * Check if product is in stock
     */
    public function isInStock(): bool
    {
        return $this->getCurrentStockQuantity() > 0;
    }

    /**
     * Check if stock is below minimum level
     */
    public function isStockLow(): bool
    {
        if (!$this->stock || !$this->stock->getMinimumQuantity()) {
            return false;
        }
        
        return $this->stock->getQuantity() <= $this->stock->getMinimumQuantity();
    }

    /**
     * Get stock status message
     */
    public function getStockStatus(): string
    {
        if (!$this->stock) {
            return 'No stock information';
        }

        $quantity = $this->stock->getQuantity();
        $minQuantity = $this->stock->getMinimumQuantity();

        if ($quantity === 0) {
            return 'Out of stock';
        }

        if ($minQuantity && $quantity <= $minQuantity) {
            return 'Low stock';
        }

        return 'In stock';
    }

    /**
     * Get stock type
     */
    public function getStockType(): ?string
    {
        return $this->stock ? $this->stock->getStockType() : null;
    }

    /**
     * Get storage location
     */
    public function getStorageLocation(): ?string
    {
        return $this->stock ? $this->stock->getLocation() : null;
    }
}