<?php

namespace App\Repository;

use App\Entity\LibraryEntry;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<LibraryEntry> */
class LibraryEntryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LibraryEntry::class);
    }

    /** @return LibraryEntry[] */
    public function findByKind(string $kind): array
    {
        return $this->findBy(['kind' => $kind], ['name' => \SortDirection::Ascending]);
    }
}
