<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class UserController extends AbstractController
{
    #[IsGranted('ROLE_USER')]
    #[Route('/user', name: 'app_user')]
    public function index(UserRepository $userRepository): Response
    {
        return $this->render('user/index.html.twig', [
            'users' => $userRepository->findAll(),
        ]);
    }

    // Cambiar el rol: ROLE_USER lo tienen todos (lo añade getRoles()), aquí solo se da o se quita ROLE_ADMIN
    #[IsGranted('ROLE_USER')]   // cuando ya haya un admin: ROLE_ADMIN
    #[Route('/user/{id}/edit', name: 'app_user_edit', methods: ['GET', 'POST'])]
    public function edit(User $user, Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createFormBuilder()
            ->add('admin', CheckboxType::class, [
                'label' => 'Administrador',
                'required' => false,
                'data' => in_array('ROLE_ADMIN', $user->getRoles()),
            ])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // ROLE_USER no se guarda: getRoles() lo añade siempre, así nunca queda solo admin
            $user->setRoles($form->get('admin')->getData() ? ['ROLE_ADMIN'] : []);
            $entityManager->flush();

            $this->addFlash('success', 'Roles de ' . $user->getUsername() . ' actualizados.');

            return $this->redirectToRoute('app_user', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('user/edit.html.twig', [
            'user' => $user,
            'form' => $form,
        ]);
    }
}
