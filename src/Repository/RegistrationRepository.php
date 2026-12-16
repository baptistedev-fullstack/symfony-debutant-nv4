<?php

namespace App\Repository;

use App\Entity\Registration;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Registration>
 */
class RegistrationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Registration::class);
    }

    /**
     * Places prises : chaque inscrit compte pour une place, plus ses accompagnants.
     */
    public function countTakenSeats(): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COALESCE(SUM(1 + r.companions), 0)')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
