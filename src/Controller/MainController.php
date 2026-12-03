<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\PokedexRepository;

final class MainController extends AbstractController
{
    #[Route('/', name: 'app_main')]
    public function index(PokedexRepository $pokedexRepository): Response
    {
        // Si ya ha elegido su pokémon, no se le vuelve a ofrecer la elección: va a su lista
        $elegido = $this->getUser()?->getPokemon()->first() ?: null;
        if ($elegido) {
            return $this->redirectToRoute('app_pokemon_index');
        }

        // 3 pokémon aleatorios para elegir
        $pokemones = $pokedexRepository->findAll();
        shuffle($pokemones);
        $pokemones = array_slice($pokemones, 0, 3);

        return $this->render('main/index.html.twig', [
            'pokemones' => $pokemones,
        ]);
    }
}
