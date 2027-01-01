<?php

declare(strict_types=1);

namespace AppBundle\MembershipFee\Entity\Repository;

use AppBundle\Association\MemberType;
use AppBundle\Controller\Admin\Membership\MembershipFeePayment;
use AppBundle\Doctrine\EntityRepository;
use AppBundle\MembershipFee\CotisationPersonnePhysique;
use AppBundle\MembershipFee\Entity\Cotisation;
use DateTime;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends EntityRepository<Cotisation>
 */
class CotisationRepository extends EntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Cotisation::class);
    }

    public function getMembershipStartingDate(MemberType $typePersonne, int $idPersonne): DateTime
    {
        return $this->getLatestByUserTypeAndId($typePersonne, $idPersonne)->dateFin ?? new DateTime();
    }

    public function generateInvoiceNumber(): string
    {
        $result = $this->getEntityManager()->getConnection()->createQueryBuilder()
            ->select('MAX(CAST(SUBSTRING_INDEX(numero_facture, \'-\', -1) AS UNSIGNED)) + 1 as number')
            ->from('afup_cotisations')
            ->where('LEFT(numero_facture, 4) = :date')
            ->orWhere('LEFT(numero_facture, 10) = :prefixed_date')
            ->setParameter('date', date('Y'))
            ->setParameter('prefixed_date', 'COTIS-' . date('Y'))
            ->executeQuery()
            ->fetchOne();

        return 'COTIS-' . date('Y') . '-' . (is_numeric($result) ? (int) $result : 1);
    }

    public function updatePayment(int $id, MembershipFeePayment $typeReglement, string $informationsReglement): bool
    {
        $cotisation = $this->find($id);
        if (!$cotisation instanceof Cotisation) {
            return false;
        }

        $cotisation->typeReglement = $typeReglement;
        $cotisation->informationsReglement = $informationsReglement;
        $this->save($cotisation);

        return true;
    }

    public function getLatestByUserTypeAndId(MemberType $typePersonne, int $idPersonne): ?Cotisation
    {
        return $this->findOneBy(
            ['typePersonne' => $typePersonne, 'idPersonne' => $idPersonne],
            ['dateFin' => 'DESC'],
        );
    }

    /**
     * @return Cotisation[]
     */
    public function getListByUserTypeAndId(MemberType $typePersonne, int $idPersonne): array
    {
        return $this->findBy(
            ['typePersonne' => $typePersonne, 'idPersonne' => $idPersonne],
            ['dateFin' => 'DESC'],
        );
    }

    /**
     * @return list<CotisationPersonnePhysique>
     */
    public function searchMemberSubscriptions(string $search): array
    {
        $rsm = $this->createResultSetMappingBuilder('cotis');
        $rsm->addScalarResult('nom', 'nom');
        $rsm->addScalarResult('prenom', 'prenom');
        $rsm->addScalarResult('email', 'email');
        $rsm->addScalarResult('login', 'login');

        // Jointure externe : la cotisation d'un membre supprimé doit rester trouvable
        $query = $this->getEntityManager()->createNativeQuery(
            sprintf(
                'SELECT %s, pers.nom, pers.prenom, pers.email, pers.login
                FROM afup_cotisations cotis
                LEFT JOIN afup_personnes_physiques pers ON pers.id = cotis.id_personne
                WHERE cotis.type_personne = :memberType
                AND (
                    cotis.informations_reglement LIKE :like
                    OR cotis.numero_facture LIKE :like
                    OR cotis.commentaires LIKE :like
                    OR pers.login LIKE :like
                    OR pers.email LIKE :like
                    OR pers.nom LIKE :like
                    OR pers.prenom LIKE :like
                )',
                $rsm->generateSelectClause(),
            ),
            $rsm,
        );
        $query->setParameters([
            'memberType' => MemberType::MemberPhysical->value,
            'like' => '%' . $search . '%',
        ]);

        /** @var list<array{0: Cotisation, nom: ?string, prenom: ?string, email: ?string, login: ?string}> $lignes */
        $lignes = $query->getResult();

        return array_map(static fn(array $ligne): CotisationPersonnePhysique => new CotisationPersonnePhysique(
            $ligne[0],
            $ligne['nom'],
            $ligne['prenom'],
            $ligne['email'],
            $ligne['login'],
        ), $lignes);
    }
}
