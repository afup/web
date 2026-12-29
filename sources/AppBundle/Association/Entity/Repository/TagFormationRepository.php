<?php

declare(strict_types=1);

namespace AppBundle\Association\Entity\Repository;

use AppBundle\Association\Entity\CompanyMember;
use AppBundle\Association\Entity\TagFormation;
use AppBundle\Doctrine\EntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends EntityRepository<TagFormation>
 */
final class TagFormationRepository extends EntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TagFormation::class);
    }

    /**
     * @return list<TagFormation>
     */
    public function findAllOrdered(): array
    {
        /** @var list<TagFormation> */
        return $this->findBy([], ['libelle' => 'ASC']);
    }

    /**
     * Nombre d'entreprises qui utilisent chaque tag.
     *
     * @return array<int, int> par id de tag, seulement les tags utilisés
     */
    public function countEntreprisesParTag(): array
    {
        $rows = $this->getEntityManager()->getConnection()->createQueryBuilder()
            ->select('id_tag_formation', 'COUNT(*) AS nb')
            ->from('afup_personne_morale_tag_formation')
            ->groupBy('id_tag_formation')
            ->executeQuery()
            ->fetchAllAssociative();

        $result = [];
        foreach ($rows as $row) {
            if (!is_numeric($row['id_tag_formation']) || !is_numeric($row['nb'])) {
                throw new \UnexpectedValueException('Unexpected non-numeric value.');
            }
            $result[(int) $row['id_tag_formation']] = (int) $row['nb'];
        }

        return $result;
    }

    public function countEntreprises(TagFormation $tag): int
    {
        $nb = $this->getEntityManager()->getConnection()->createQueryBuilder()
            ->select('COUNT(*)')
            ->from('afup_personne_morale_tag_formation')
            ->where('id_tag_formation = :id')
            ->setParameter('id', $tag->id)
            ->executeQuery()
            ->fetchOne();
        if (!is_numeric($nb)) {
            throw new \UnexpectedValueException('Unexpected non-numeric value.');
        }

        return (int) $nb;
    }

    /**
     * Entreprises dont c'est le seul domaine : sa suppression leur retire leur dernier domaine.
     *
     * @return list<CompanyMember> par nom
     */
    public function findEntreprisesSansAutreDomaine(TagFormation $tag): array
    {
        /** @var list<CompanyMember> */
        return $this->getEntityManager()->createQueryBuilder()
            ->select('c')
            ->from(CompanyMember::class, 'c')
            ->innerJoin('c.tagsFormation', 't', 'WITH', 't.id = :id')
            ->andWhere('SIZE(c.tagsFormation) = 1')
            ->setParameter('id', $tag->id)
            ->orderBy('c.companyName', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Libellé et slug sont uniques. À la création, on vérifie les deux ; au renommage d'un tag, son slug ne change pas :
     * seul le libellé compte.
     */
    public function existeDeja(string $libelle, ?TagFormation $tagRenomme = null): bool
    {
        $queryBuilder = $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->where('t.libelle = :libelle')
            ->setParameter('libelle', $libelle);

        if ($tagRenomme instanceof TagFormation) {
            $queryBuilder->andWhere('t.id <> :id')->setParameter('id', $tagRenomme->id);
        } else {
            $queryBuilder->orWhere('t.slug = :slug')->setParameter('slug', new TagFormation($libelle)->slug);
        }

        return (int) $queryBuilder->getQuery()->getSingleScalarResult() > 0;
    }
}
