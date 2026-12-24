<?php

declare(strict_types=1);

namespace AppBundle\Controller\Admin\Talk;

use AppBundle\Event\AdminEventSelection;
use AppBundle\Event\Entity\Repository\PlanningRepository;
use AppBundle\Event\Model\Repository\TalkRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_EVENT_READER')]
final class IndexAction extends AbstractController
{
    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly TalkRepository $talkRepository,
        private readonly PlanningRepository $planningRepository,
    ) {}

    public function __invoke(Request $request, AdminEventSelection $eventSelection): Response
    {
        $event = $eventSelection->event;

        $data = [
            'id' => $event->getId(),
        ];
        $filterForm = $this->filterForm($data);
        $filterForm->handleRequest($request);

        if ($filterForm->isSubmitted() && $filterForm->isValid()) {
            $data = $filterForm->getData();
            $data = array_filter($data);
        }

        // Liste blanche des tris : une valeur inconnue retombe sur le tri par défaut
        // (le repository applique aussi cette liste blanche).
        $sortKey = $data['sort_key'] ?? null;
        if (!is_string($sortKey) || !array_key_exists($sortKey, TalkRepository::ADMIN_SORT_COLUMNS)) {
            $sortKey = TalkRepository::ADMIN_SORT_DEFAULT_KEY;
        }
        $sortDirection = $data['sort_direction'] ?? null;
        if (!is_string($sortDirection) || !in_array($sortDirection, ['asc', 'desc'], true)) {
            $sortDirection = TalkRepository::ADMIN_SORT_DEFAULT_DIRECTION;
        }
        $data['sort_key'] = $sortKey;
        $data['sort_direction'] = $sortDirection;

        $sessions = $this->planningRepository->enrichTalkAggregates($this->talkRepository->getByEventWithSpeakersAndVotes(
            event: $event,
            search: $data['filter'] ?? '',
            sortKey: $sortKey,
            sortDirection: $sortDirection,
            planned: $data['planned'] ?? false,
            needMentoring: $data['needs_mentoring'] ?? false,
        ));

        return $this->render('admin/talk/index.html.twig', [
            'event' => $event,
            'filter_form' => $filterForm,
            'filter' => $data,
            'event_select_form' => $eventSelection->selectForm(),
            'sessions' => $sessions,
        ]);
    }

    private function filterForm(array $data): FormInterface
    {
        return $this->formFactory->createNamedBuilder('', FormType::class, $data, [
            'csrf_protection' => false,
        ])
            ->setMethod('GET')
            ->add('filter', TextType::class, ['required' => false])
            ->add('needs_mentoring', CheckboxType::class, ['required' => false])
            ->add('planned', CheckboxType::class, ['required' => false])
            ->add('id', HiddenType::class, ['required' => false])
            ->add('sort_key', HiddenType::class, ['required' => false])
            ->add('sort_direction', HiddenType::class, ['required' => false])
            ->add('submit', SubmitType::class)
            ->getForm();
    }
}
