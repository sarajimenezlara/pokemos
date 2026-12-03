<?php

namespace App\Controller;

use App\Entity\Pokedex;
use App\Entity\Pokemon;
use App\Repository\PokedexRepository;
use App\Repository\PokemonRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/combate')]
final class CombateController extends AbstractController
{
    private const PROB_COMBATE = 70;   // % de encontrar un salvaje
    private const PROB_ESQUIVAR = 20;  // % de que el salvaje esquive tu ataque
    private const PROB_CAPTURA = 50;   // % de capturarlo
    private const VIDA_CAPTURA = 10;   // vida a partir de la cual se puede capturar

    // Botón "Combatir" de la lista
    #[Route('/empezar/{id}', name: 'app_combate_empezar', methods: ['POST'])]
    public function empezar(Pokemon $pokemon, Request $request, PokedexRepository $pokedexRepository): Response
    {
        if ($pokemon->getTrainer() !== $this->getUser()) {
            throw $this->createNotFoundException('Este pokémon no es tuyo.');
        }
        if (!$this->isCsrfTokenValid('combate' . $pokemon->getId(), $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('app_pokemon_index');
        }

        // Primero, ¿hay combate o no?
        if (rand(1, 100) > self::PROB_COMBATE) {
            $this->addFlash('error', 'No has encontrado ningún pokémon salvaje.');

            return $this->redirectToRoute('app_pokemon_index');
        }

        // Especie aleatoria de la Pokédex y CP aleatorio
        $especies = $pokedexRepository->findAll();
        $salvaje = $especies[array_rand($especies)];
        $cp = rand(Pokemon::CP_MIN, Pokemon::CP_MAX);

        // El combate vive en la sesión: los dos empiezan con la vida completa
        $request->getSession()->set('combate', [
            'pokemon' => $pokemon->getId(),
            'lifePokemon' => $pokemon->getVidaMaxima(),
            'salvaje' => $salvaje->getId(),
            'cp' => $cp,
            'lifePokemonSavage' => Pokemon::vidaParaCp($cp),
            'mensaje' => '¡Un ' . $salvaje->getName() . ' salvaje ha aparecido!',
        ]);

        return $this->redirectToRoute('app_combate');
    }

    // Pantalla del combate
    #[Route('', name: 'app_combate', methods: ['GET'])]
    public function combate(Request $request, PokemonRepository $pokemonRepository, PokedexRepository $pokedexRepository): Response
    {
        $combate = $request->getSession()->get('combate');
        if (!$combate) {
            return $this->redirectToRoute('app_pokemon_index');
        }

        return $this->render('combate/index.html.twig', [
            'combate' => $combate,
            'pokemon' => $pokemonRepository->find($combate['pokemon']),
            'salvaje' => $pokedexRepository->find($combate['salvaje']),
            'vidaMaximaSalvaje' => Pokemon::vidaParaCp($combate['cp']),
            'puedeCapturar' => $this->puedeCapturar($combate),
        ]);
    }

    #[Route('/atacar', name: 'app_combate_atacar', methods: ['POST'])]
    public function atacar(Request $request, PokemonRepository $pokemonRepository, PokedexRepository $pokedexRepository): Response
    {
        $session = $request->getSession();
        $combate = $session->get('combate');
        if (!$combate || !$this->isCsrfTokenValid('combate', $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('app_pokemon_index');
        }

        $pokemon = $pokemonRepository->find($combate['pokemon']);
        $salvaje = $pokedexRepository->find($combate['salvaje']);

        // Tu turno: el salvaje puede esquivar
        if (rand(1, 100) <= self::PROB_ESQUIVAR) {
            $combate['mensaje'] = '¡' . $salvaje->getName() . ' ha esquivado el ataque!';
        } else {
            $fuerza = $pokemon->getFuerza();
            $combate['lifePokemonSavage'] = max(0, $combate['lifePokemonSavage'] - $fuerza);
            $combate['mensaje'] = $pokemon->getPokedex()->getName() . ' ha hecho ' . $fuerza . ' de daño.';
        }

        if ($combate['lifePokemonSavage'] === 0) {
            $session->remove('combate');
            $this->addFlash('success', '¡Has ganado! ' . $salvaje->getName() . ' ha sido derrotado.');

            return $this->redirectToRoute('app_pokemon_index');
        }

        return $this->turnoSalvaje($session, $combate, $pokemon, $salvaje);
    }

    #[Route('/capturar', name: 'app_combate_capturar', methods: ['POST'])]
    public function capturar(Request $request, PokemonRepository $pokemonRepository, PokedexRepository $pokedexRepository, EntityManagerInterface $entityManager): Response
    {
        $session = $request->getSession();
        $combate = $session->get('combate');
        if (!$combate || !$this->puedeCapturar($combate)
            || !$this->isCsrfTokenValid('combate', $request->getPayload()->getString('_token'))) {
            return $this->redirectToRoute('app_combate');
        }

        $pokemon = $pokemonRepository->find($combate['pokemon']);
        $salvaje = $pokedexRepository->find($combate['salvaje']);

        if (rand(1, 100) <= self::PROB_CAPTURA) {
            $nuevo = new Pokemon();
            $nuevo->setTrainer($this->getUser());
            $nuevo->setPokedex($salvaje);
            $nuevo->setCombatPoints($combate['cp']);
            $entityManager->persist($nuevo);
            $entityManager->flush();

            $session->remove('combate');
            $this->addFlash('success', '¡' . $salvaje->getName() . ' capturado!');

            return $this->redirectToRoute('app_pokemon_index');
        }

        // Fallar la captura gasta tu turno: ahora le toca al salvaje
        $combate['mensaje'] = '¡' . $salvaje->getName() . ' se ha escapado de la Pokéball!';

        return $this->turnoSalvaje($session, $combate, $pokemon, $salvaje);
    }

    #[Route('/huir', name: 'app_combate_huir', methods: ['POST'])]
    public function huir(Request $request): Response
    {
        if ($this->isCsrfTokenValid('combate', $request->getPayload()->getString('_token'))) {
            $request->getSession()->remove('combate');
            $this->addFlash('error', 'Has huido del combate.');
        }

        return $this->redirectToRoute('app_pokemon_index');
    }

    // Turno del salvaje: te ataca según su CP; si tu vida llega a 0, pierdes
    private function turnoSalvaje(SessionInterface $session, array $combate, Pokemon $pokemon, Pokedex $salvaje): Response
    {
        $fuerza = Pokemon::fuerzaParaCp($combate['cp']);
        $combate['lifePokemon'] = max(0, $combate['lifePokemon'] - $fuerza);
        $combate['mensaje'] .= ' ' . $salvaje->getName() . ' te ha hecho ' . $fuerza . ' de daño.';

        if ($combate['lifePokemon'] === 0) {
            $session->remove('combate');
            $this->addFlash('error', 'Has perdido: ' . $pokemon->getPokedex()->getName() . ' se ha debilitado.');

            return $this->redirectToRoute('app_pokemon_index');
        }

        $session->set('combate', $combate);

        return $this->redirectToRoute('app_combate');
    }

    // Capturar: solo con poca vida y si no tienes ya esa especie
    private function puedeCapturar(array $combate): bool
    {
        if ($combate['lifePokemonSavage'] > self::VIDA_CAPTURA) {
            return false;
        }

        foreach ($this->getUser()->getPokemon() as $mio) {
            if ($mio->getPokedex()->getId() === $combate['salvaje']) {
                return false;
            }
        }

        return true;
    }
}
