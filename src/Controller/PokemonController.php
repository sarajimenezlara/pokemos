<?php

namespace App\Controller;

use App\Entity\Pokedex;
use App\Entity\Pokemon;
use App\Repository\PokemonRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/pokemon')]
final class PokemonController extends AbstractController
{
    #[Route(name: 'app_pokemon_index', methods: ['GET'])]
    public function index(PokemonRepository $pokemonRepository): Response
    {
        // Solo los pokémon del usuario con la sesión iniciada
        return $this->render('pokemon/index.html.twig', [
            'pokemon' => $pokemonRepository->findBy(['trainer' => $this->getUser()]),
        ]); 
    }

    // Si el pokémon es de otro entrenador, hacemos como si no existiera (404)
    private function comprobarPokemonTrainer(Pokemon $pokemon): void
    {
        if ($pokemon->getTrainer() !== $this->getUser()) {
            throw $this->createNotFoundException('Este pokémon no es tuyo.');
        }
    }


    #[IsGranted('ROLE_USER')]
    #[Route('/catch/{id}', name: 'app_pokemon_catch', methods: ['POST'])]
    public function catch(Pokedex $pokedex, Request $request, EntityManagerInterface $entityManager): Response
    {
        // Solo por POST y con token: así ni Turbo (al pasar el ratón) ni recargar la página capturan de más
        if (!$this->isCsrfTokenValid('catch', $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('app_main');
        }

        // Cada entrenador solo puede elegir un pokémon, una vez
        if (!$this->getUser()->getPokemon()->isEmpty()) {
            $this->addFlash('error', '¡Ya has elegido tu pokémon!');

            return $this->redirectToRoute('app_main');
        }

        $pokemon = new Pokemon();
        $pokemon -> setCombatPoints(rand(Pokemon::CP_MIN, Pokemon::CP_MAX));
        $pokemon -> setTrainer($this->getUser());
        $pokemon -> setPokedex($pokedex);


        $entityManager->persist($pokemon);
        $entityManager->flush();

        $this->addFlash('success', '¡Has capturado a ' . $pokedex->getName() . '!');

        return $this->redirectToRoute('app_pokemon_index', [], Response::HTTP_SEE_OTHER);
    }

    // Entrenar: suma unos puntos de combate aleatorios al pokémon
    #[Route('/{id}/train', name: 'app_pokemon_train', methods: ['POST'])]
    public function train(Pokemon $pokemon, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->comprobarPokemonTrainer($pokemon);

        // Solo por POST y con token, como en catch: recargar no suma puntos
        if (!$this->isCsrfTokenValid('train' . $pokemon->getId(), $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('app_pokemon_index');
        }

        // El CP no pasa del máximo (la vida tampoco pasaría de VIDA_MAX)
        if ($pokemon->getCombatPoints() >= Pokemon::CP_MAX) {
            $this->addFlash('error', '¡Tu pokémon ya está al máximo!');

            return $this->redirectToRoute('app_pokemon_index');
        }

        $extra = rand(1, 20);
        $pokemon->setCombatPoints(min(Pokemon::CP_MAX, $pokemon->getCombatPoints() + $extra));
        $entityManager->flush();

        $this->addFlash('success', "¡Tu pokémon ha ganado $extra CP!");

        return $this->redirectToRoute('app_pokemon_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}', name: 'app_pokemon_delete', methods: ['POST'])]
    public function delete(Request $request, Pokemon $pokemon, EntityManagerInterface $entityManager): Response
    {
        $this->comprobarPokemonTrainer($pokemon);

        if ($this->isCsrfTokenValid('delete'.$pokemon->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($pokemon);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_pokemon_index', [], Response::HTTP_SEE_OTHER);
    }
}
