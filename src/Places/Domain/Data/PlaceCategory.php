<?php

declare(strict_types=1);

namespace App\Places\Domain\Data;

use Symfony\Component\Translation\TranslatableMessage;
use function Symfony\Component\Translation\t;

/**
 * The order of the cases is the order of precedence: a hotel that has a restaurant is a hotel.
 */
enum PlaceCategory: string
{
    case LODGING = 'lodging';

    case WORSHIP = 'worship';

    case MUSEUM = 'museum';

    case SHOPPING = 'shopping';

    case RESTAURANT = 'restaurant';

    case CAFE = 'cafe';

    case BAR = 'bar';

    case LEISURE = 'leisure';

    case NATURE = 'nature';

    case TRANSPORT = 'transport';

    case SIGHT = 'sight';

    case NEIGHBORHOOD = 'neighborhood';

    case OTHER = 'other';

    /**
     * @param array<PlaceType> $types
     */
    public static function fromTypes(array $types): self
    {
        foreach (self::cases() as $category) {
            foreach ($types as $type) {
                if (in_array($type, $category->types(), true)) {
                    return $category;
                }
            }
        }

        // Google also tags bakeries and restaurants as "store", so it only counts when nothing else matched
        return in_array(PlaceType::STORE, $types, true) ? self::SHOPPING : self::OTHER;
    }

    public function toTranslatable(): TranslatableMessage
    {
        return match ($this) {
            self::LODGING => t('place_category.lodging'),
            self::WORSHIP => t('place_category.worship'),
            self::MUSEUM => t('place_category.museum'),
            self::SHOPPING => t('place_category.shopping'),
            self::RESTAURANT => t('place_category.restaurant'),
            self::CAFE => t('place_category.cafe'),
            self::BAR => t('place_category.bar'),
            self::LEISURE => t('place_category.leisure'),
            self::NATURE => t('place_category.nature'),
            self::TRANSPORT => t('place_category.transport'),
            self::SIGHT => t('place_category.sight'),
            self::NEIGHBORHOOD => t('place_category.neighborhood'),
            self::OTHER => t('place_category.other'),
        };
    }

    /**
     * @return list<PlaceType>
     */
    private function types(): array
    {
        return match ($this) {
            self::LODGING => [
                PlaceType::BED_AND_BREAKFAST,
                PlaceType::CAMPGROUND,
                PlaceType::CAMPING_CABIN,
                PlaceType::COTTAGE,
                PlaceType::EXTENDED_STAY_HOTEL,
                PlaceType::FARMSTAY,
                PlaceType::GUEST_HOUSE,
                PlaceType::HOSTEL,
                PlaceType::HOTEL,
                PlaceType::LODGING,
                PlaceType::MOTEL,
                PlaceType::PRIVATE_GUEST_ROOM,
                PlaceType::RESORT_HOTEL,
                PlaceType::RV_PARK,
            ],
            self::WORSHIP => [
                PlaceType::CHURCH,
                PlaceType::HINDU_TEMPLE,
                PlaceType::MOSQUE,
                PlaceType::PLACE_OF_WORSHIP,
                PlaceType::SYNAGOGUE,
            ],
            self::MUSEUM => [PlaceType::MUSEUM],
            self::SHOPPING => [
                PlaceType::AUTO_PARTS_STORE,
                PlaceType::BICYCLE_STORE,
                PlaceType::BOOK_STORE,
                PlaceType::CELL_PHONE_STORE,
                PlaceType::CLOTHING_STORE,
                PlaceType::CONVENIENCE_STORE,
                PlaceType::DEPARTMENT_STORE,
                PlaceType::DISCOUNT_STORE,
                PlaceType::ELECTRONICS_STORE,
                PlaceType::FURNITURE_STORE,
                PlaceType::GIFT_SHOP,
                PlaceType::GROCERY_STORE,
                PlaceType::HARDWARE_STORE,
                PlaceType::HOME_GOODS_STORE,
                PlaceType::HOME_IMPROVEMENT_STORE,
                PlaceType::JEWELRY_STORE,
                PlaceType::LIQUOR_STORE,
                PlaceType::MARKET,
                PlaceType::PET_STORE,
                PlaceType::SHOE_STORE,
                PlaceType::SHOPPING_MALL,
                PlaceType::SPORTING_GOODS_STORE,
                PlaceType::SUPERMARKET,
                PlaceType::WHOLESALER,
            ],
            self::RESTAURANT => [
                PlaceType::AMERICAN_RESTAURANT,
                PlaceType::BARBECUE_RESTAURANT,
                PlaceType::BRAZILIAN_RESTAURANT,
                PlaceType::BREAKFAST_RESTAURANT,
                PlaceType::BRUNCH_RESTAURANT,
                PlaceType::CHINESE_RESTAURANT,
                PlaceType::FAST_FOOD_RESTAURANT,
                PlaceType::FRENCH_RESTAURANT,
                PlaceType::GREEK_RESTAURANT,
                PlaceType::HAMBURGER_RESTAURANT,
                PlaceType::INDIAN_RESTAURANT,
                PlaceType::INDONESIAN_RESTAURANT,
                PlaceType::ITALIAN_RESTAURANT,
                PlaceType::JAPANESE_RESTAURANT,
                PlaceType::KOREAN_RESTAURANT,
                PlaceType::LEBANESE_RESTAURANT,
                PlaceType::MEAL_DELIVERY,
                PlaceType::MEAL_TAKEAWAY,
                PlaceType::MEDITERRANEAN_RESTAURANT,
                PlaceType::MEXICAN_RESTAURANT,
                PlaceType::MIDDLE_EASTERN_RESTAURANT,
                PlaceType::PIZZA_RESTAURANT,
                PlaceType::RAMEN_RESTAURANT,
                PlaceType::RESTAURANT,
                PlaceType::SANDWICH_SHOP,
                PlaceType::SEAFOOD_RESTAURANT,
                PlaceType::SPANISH_RESTAURANT,
                PlaceType::STEAK_HOUSE,
                PlaceType::SUSHI_RESTAURANT,
                PlaceType::THAI_RESTAURANT,
                PlaceType::TURKISH_RESTAURANT,
                PlaceType::VEGAN_RESTAURANT,
                PlaceType::VEGETARIAN_RESTAURANT,
                PlaceType::VIETNAMESE_RESTAURANT,
            ],
            self::CAFE => [
                PlaceType::BAKERY,
                PlaceType::CAFE,
                PlaceType::COFFEE_SHOP,
                PlaceType::FOOD,
                PlaceType::ICE_CREAM_SHOP,
            ],
            self::BAR => [PlaceType::BAR, PlaceType::NIGHT_CLUB],
            self::LEISURE => [
                PlaceType::AMUSEMENT_CENTER,
                PlaceType::AMUSEMENT_PARK,
                PlaceType::AQUARIUM,
                PlaceType::ATHLETIC_FIELD,
                PlaceType::BOWLING_ALLEY,
                PlaceType::CASINO,
                PlaceType::EVENT_VENUE,
                PlaceType::FITNESS_CENTER,
                PlaceType::GOLF_COURSE,
                PlaceType::GYM,
                PlaceType::MOVIE_THEATER,
                PlaceType::PERFORMING_ARTS_THEATER,
                PlaceType::PLAYGROUND,
                PlaceType::SKI_RESORT,
                PlaceType::SPORTS_CLUB,
                PlaceType::SPORTS_COMPLEX,
                PlaceType::STADIUM,
                PlaceType::SWIMMING_POOL,
                PlaceType::ZOO,
            ],
            self::NATURE => [
                PlaceType::DOG_PARK,
                PlaceType::HIKING_AREA,
                PlaceType::NATIONAL_PARK,
                PlaceType::NATURAL_FEATURE,
                PlaceType::PARK,
            ],
            self::TRANSPORT => [
                PlaceType::AIRPORT,
                PlaceType::BUS_STATION,
                PlaceType::BUS_STOP,
                PlaceType::FERRY_TERMINAL,
                PlaceType::HELIPORT,
                PlaceType::LIGHT_RAIL_STATION,
                PlaceType::MARINA,
                PlaceType::PARK_AND_RIDE,
                PlaceType::SUBWAY_STATION,
                PlaceType::TAXI_STAND,
                PlaceType::TRAIN_STATION,
                PlaceType::TRANSIT_DEPOT,
                PlaceType::TRANSIT_STATION,
                PlaceType::TRUCK_STOP,
            ],
            self::SIGHT => [
                PlaceType::ART_GALLERY,
                PlaceType::CULTURAL_CENTER,
                PlaceType::HISTORICAL_LANDMARK,
                PlaceType::LANDMARK,
                PlaceType::LIBRARY,
                PlaceType::TOURIST_ATTRACTION,
                PlaceType::TOWN_SQUARE,
            ],
            self::NEIGHBORHOOD => [
                PlaceType::LOCALITY,
                PlaceType::NEIGHBORHOOD,
                PlaceType::SUBLOCALITY,
                PlaceType::SUBLOCALITY_LEVEL_1,
                PlaceType::SUBLOCALITY_LEVEL_2,
            ],
            self::OTHER => [],
        };
    }
}
