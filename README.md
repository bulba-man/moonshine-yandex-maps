# MoonShine Yandex Maps

Два поля для MoonShine 4. С `YandexMap` можно отметить на карте адрес магазина, а с `YandexMapPolygon` — нарисовать зоны доставки и выгрузить их в JSON.

![MoonShine Yandex Maps](screens/cover.png)

## Установка

Требуется PHP 8.2 или выше.

```bash
composer require "goodappr/moonshine-yandex-maps:^2.0"
```

Получите [ключ JavaScript API Яндекс Карт](https://developer.tech.yandex.ru/), ограничьте его доменами сайта и добавьте в `.env`.

```dotenv
YANDEX_MAPS_API_KEY=ваш_ключ
```

## Адрес магазина и зоны доставки

Создайте две JSON-колонки `location` и `delivery_zones` с поддержкой `NULL`. В модели задайте для обеих приведение к `array`.

В форму ресурса добавьте нужные поля.

```php
use MoonShine\UI\Fields\Text;
use MoonShine\YandexMaps\Fields\YandexMap;
use MoonShine\YandexMaps\Fields\YandexMapPolygon;

return [
    YandexMap::make('Магазин', 'location')
        ->coordinates([55.751574, 37.573856])
        ->zoom(14)
        ->customBalloonFields([
            Text::make('Адрес', 'address'),
            Text::make('Как пройти', 'description'),
        ])
        ->showMiniMapOnIndex(),

    YandexMapPolygon::make('Зоны доставки', 'delivery_zones')
        ->coordinates([37.573856, 55.751574])
        ->zoom(11)
        ->polygonColors(['#16A34A', '#F59E0B', '#DC2626']),
];
```

**Порядок координат у полей разный.** В примере обе карты открываются в одном месте. `coordinates()` задаёт начальный центр, метку выбирают в форме.

| Поле | Порядок координат | Что хранится в JSON |
| --- | --- | --- |
| `YandexMap` | `[широта, долгота]` | `lat`, `lng`, `coordinates`, содержимое балуна и настройки метки |
| `YandexMapPolygon` | `[долгота, широта]` | Список полигонов. В `coordinates` первое кольцо задаёт границу, остальные — исключённые участки |

## Особенности использования

- Если адрес уже есть в модели, укажите `->balloonContent(['address' => 'model.address'])` вместо отдельного поля адреса.
- Если у модели есть `latitude` и `longitude`, метка записывает координаты и в эти колонки. Для дополнительных меток на той же модели задайте `->mirrorCoordinates(false)`.
- В `Json` и FlexibleLayouts обе карты хранятся внутри родительского поля. Отдельные колонки для них не нужны.
- Импорт JSON добавляет полигоны к существующим. Чтобы заменить все зоны, сначала очистите список.

[MIT](LICENSE)
