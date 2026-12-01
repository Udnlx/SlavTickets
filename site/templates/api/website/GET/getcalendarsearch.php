<?php

namespace ProcessWire;

$arr_buses = [];
$arr_calendar_search = [];

if ($input->get['from'] && $input->get['where']) {

    $from = trim($sanitizer->text($input->get['from']));
    $where = trim($sanitizer->text($input->get['where']));

    $bus_pages = $pages->find(
        "template=buses_item, station_start.title^=" . $sanitizer->selectorValue($from) . ", station_finish.title^=" . $sanitizer->selectorValue($where)
    );

    // Праздничные дни: 25.12 – 10.01 каждого года
    $holiday_dates = [
        '12-25', '12-26', '12-27', '12-28', '12-29', '12-30', '12-31',
        '01-01', '01-02', '01-03', '01-04', '01-05',
        '01-06', '01-07', '01-08', '01-09', '01-10',
    ];

    foreach ($bus_pages as $bus_page) {
        $price = 5000;
        $matched_row = null;

        foreach ($bus_page->table_price as $price_row) {
            $nameStation = trim($price_row->name_station);
            $nameStationFinish = trim($price_row->name_station_finish);

            $startMatch = mb_stripos($nameStation, $from) === 0;
            $finishMatch = mb_stripos($nameStationFinish, $where) === 0;

            if ($startMatch && $finishMatch) {
                $price = !empty($price_row->price_ticket) ? (float)$price_row->price_ticket : 5000;
                $matched_row = $price_row;
                break;
            }
        }

        if ($bus_page->title) {
            $year = date('Y');
            $year_plus = date('Y', strtotime('+1 year'));

            foreach ($bus_page->bus_calendar as $bc_item) {
                if ($bc_item->days && $bc_item->month) {
                    $arr_bus_calendar_days = explode(',', $bc_item->days);

                    foreach ($arr_bus_calendar_days as $day) {
                        $day = trim($day);

                        if ($day === '') {
                            continue;
                        }

                        $month = (string) $bc_item->month;

                        // Праздничная надбавка автобуса
                        $holiday_price = 0;
                        if (in_array($month . '-' . $day, $holiday_dates, true)) {
                            $holiday_price = (int) $bus_page->extra_price;
                        }

                        // Наценка по календарю наценок автобуса
                        $extra_price = 0;
                        foreach ($bus_page->extra_calendar as $ec_item) {
                            if (!$ec_item->days || !$ec_item->month) continue;
                            if ((string) $ec_item->month !== $month) continue;

                            foreach (explode(',', $ec_item->days) as $ec_day) {
                                if (trim($ec_day) === $day) {
                                    $extra_price = (int) $ec_item->extra_price;
                                    break 2;
                                }
                            }
                        }

                        // Наценка по календарю отрезков — только для совпавшего маршрута
                        $piece_price = 0;
                        if ($matched_row) {
                            foreach ($bus_page->extra_calendar_piece as $ep_item) {
                                if (!$ep_item->days || !$ep_item->month) continue;
                                if ((string) $ep_item->month !== $month) continue;

                                if (trim((string) $ep_item->name_station) !== trim((string) $matched_row->name_station)) continue;
                                if (trim((string) $ep_item->name_station_finish) !== trim((string) $matched_row->name_station_finish)) continue;

                                foreach (explode(',', $ep_item->days) as $ep_day) {
                                    if (trim($ep_day) === $day) {
                                        $piece_price = (int) $ep_item->extra_price;
                                        break 2;
                                    }
                                }
                            }
                        }

                        $total_price = $price + $holiday_price + $extra_price + $piece_price;

                        $arr_calendar_search[] = [
                            'date' => $day . '.' . $month . '.' . $year,
                            'price' => $total_price,
                            'holidayPrice' => $holiday_price,
                            'extraPrice' => $extra_price,
                            'piecePrice' => $piece_price,
                        ];

                        $arr_calendar_search[] = [
                            'date' => $day . '.' . $month . '.' . $year_plus,
                            'price' => $total_price,
                            'holidayPrice' => $holiday_price,
                            'extraPrice' => $extra_price,
                            'piecePrice' => $piece_price,
                        ];
                    }
                }
            }
        }

        $arr_buses[] = [
            'id' => $bus_page->id,
            'title' => $bus_page->title,
            'price' => $price,
        ];
    }

    $calendar_unique = [];

    foreach ($arr_calendar_search as $item) {
        $date = $item['date'];
        $itemPrice = (float)$item['price'];

        if (!isset($calendar_unique[$date])) {
            $calendar_unique[$date] = $item;
        } elseif ($itemPrice < (float)$calendar_unique[$date]['price']) {
            $calendar_unique[$date] = $item;
        }
    }

    $result["buses"] = $arr_buses;
    $result["calendar"] = array_values($calendar_unique);

} else {
    $result = setError('Не достаточно параметров для запроса', $result, 404);
}