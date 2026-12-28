<?php

declare(strict_types=1);

namespace App\Places\Infrastructure\Symfony\Controller;

use App\Places\Application\PlaceFiltersFactory;
use App\Places\Domain\Data\Route as RoutePlaces;
use App\Places\Domain\Repository\PlaceRepository;
use App\Shared\Infrastructure\Symfony\HttpCache\CacheableResponseTrait;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Map\Bridge\Leaflet\LeafletOptions;
use Symfony\UX\Map\Bridge\Leaflet\Option\ControlPosition;
use Symfony\UX\Map\Bridge\Leaflet\Option\ZoomControlOptions;
use Symfony\UX\Map\InfoWindow;
use Symfony\UX\Map\Map;
use Symfony\UX\Map\Marker;
use Symfony\UX\Map\Point;

final class ViewPlacesController extends AbstractController
{
    use CacheableResponseTrait;

    #[Route(path: [
        'en' => '/places',
        'fr' => '/fr/lieux',
    ], name: RoutePlaces::INDEX->value, options: [
        'sitemap' => true,
    ], methods: ['GET'])]
    public function __invoke(
        Request $request,
        PlaceRepository $placeRepository,
        PlaceFiltersFactory $placeFiltersFactory,
        LoggerInterface $logger
    ): Response {
        $latestPlace = $placeRepository->getOneLatestUpdated();

        $response = $this->createCacheableResponse(
            etag: [$latestPlace],
            lastModified: $latestPlace->getUpdatedAt(),
            sharedMaxAge: 60 * 60 * 24 * 14,
        );

        if ($response->isNotModified($request)) {
            return $response;
        }

        $map = new Map(
            options: new LeafletOptions()
                ->zoomControlOptions(new ZoomControlOptions(position: ControlPosition::TOP_RIGHT)),
            center: new Point(0, 0),
            zoom: 2,
        );

        $places = $placeRepository->findAll();

        foreach ($places as $place) {
            if ($place->getAddress() === null) {
                continue;
            }

            $map->addMarker(new Marker(
                position: new Point(...$place->getAddress()->getCoordinates()),
                title: $place->getAddress()
                    ->getName(),
                infoWindow: new InfoWindow(
                    content: $this->renderView('places/_info_window.html.twig', [
                        'place' => $place,
                    ]),
                ),
                extra: [
                    'icon_mask_uri' => $place->getIconMaskUri(),
                    'country' => $place->getAddress()
                        ->getCountry(),
                    'category' => $place->getCategory()->value,
                ]
            ));
        }

        return $this->render('places/home.html.twig', [
            'map' => $map,
            'continent_filters' => $placeFiltersFactory->continents($places),
            'category_filters' => $placeFiltersFactory->categories($places),
        ], $response);
    }
}
