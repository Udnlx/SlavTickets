<?php

namespace ProcessWire;

if ($input->get['departure']) {

	$bus_pages = $pages->find("template=buses_item, sort=sort");
	$all_bus_ondate = [];

	foreach ($bus_pages as $bus) {
		$departure_date = $input->get['departure'];
		$departure_date_exp = explode("-", $departure_date);
		$month = $departure_date_exp[1];
		$day = $departure_date_exp[2];

		foreach($bus->bus_calendar as $bc_item) {
			if ($bc_item->month == $month) {
				$arr_bus_calendar_days = explode(',', $bc_item->days);
				foreach ($arr_bus_calendar_days as $bc_day) {
					if ($bc_day == $day) {
						$bus_tickets_ondate = $pages->find("template=purchased_tickets, id_bus=" . $bus->id . ", date_depart=" . $departure_date . "");
						$count_tickets = count($bus_tickets_ondate);
						$max_seat = 53;
						$free_seat = $max_seat - $count_tickets;

						// Праздничная надбавка автобуса: 25.12 – 10.01 каждого года
						$holiday_price = 0;
						$holiday_dates = [
							'12-25', '12-26', '12-27', '12-28', '12-29', '12-30', '12-31',
							'01-01', '01-02', '01-03', '01-04', '01-05',
							'01-06', '01-07', '01-08', '01-09', '01-10',
						];
						if (in_array($month . '-' . $day, $holiday_dates, true)) {
							$holiday_price = (int) $bus->extra_price;
						}

						// Наценка по календарю наценок для этого автобуса
						$extra_price = 0;
						foreach ($bus->extra_calendar as $ec_item) {
							if (!$ec_item->days || !$ec_item->month) continue;

							// месяц в календаре и в запросе — двухзначный, сравниваем строго
							if ((string) $ec_item->month !== (string) $month) continue;

							$arr_extra_days = explode(',', $ec_item->days);
							foreach ($arr_extra_days as $ec_day) {
								if (trim($ec_day) === (string) $day) {
									$extra_price = (int) $ec_item->extra_price;
									break 2; // нашли первую запись — выходим из обоих циклов
								}
							}
						}

						$table_bus = $bus->table_price;
						foreach ($table_bus as $item) {
							$departure = $item->name_station;
							$departure_point = mb_substr($departure, 0, mb_strlen($departure, 'UTF-8') - 5, 'UTF-8'); 
							$departure_time = mb_substr($departure, -5, null, 'UTF-8');
							$departure_station = $item->departure_station;

							$destination = $item->name_station_finish;
							$destination_point = mb_substr($destination, 0, mb_strlen($destination, 'UTF-8') - 5, 'UTF-8');
							$destination_time = mb_substr($destination, -5, null, 'UTF-8');
							$destination_station = $item->destination_station;

							// Наценка по календарю отрезков для этого маршрута
							$piece_price = 0;
							foreach ($bus->extra_calendar_piece as $ep_item) {
								if (!$ep_item->days || !$ep_item->month) continue;

								// месяц в календаре и в запросе — двухзначный
								if ((string) $ep_item->month !== (string) $month) continue;

								// отрезок должен совпасть точно: и начало, и конец
								if (trim((string) $ep_item->name_station) !== trim((string) $item->name_station)) continue;
								if (trim((string) $ep_item->name_station_finish) !== trim((string) $item->name_station_finish)) continue;

								$arr_piece_days = explode(',', $ep_item->days);
								foreach ($arr_piece_days as $ep_day) {
									if (trim($ep_day) === (string) $day) {
										$piece_price = (int) $ep_item->extra_price;
										break 2; // первая найденная запись — выходим
									}
								}
							}

							$all_bus_ondate[] = [
							"id" => $bus->id,
							"idRoute" => $item->id,
							"name" => $departure_point . ' - ' . $destination_point,
							"departurePoint" => $departure_point,
							"departureTime" => $departure_time,
							"departureStation" => $departure_station,
							"travelTime" => $item->travel_time,
							"nextDay" => $item->next_day,
							"destinationPoint" => $destination_point,
							"destinationTime" => $destination_time,
							"destinationStation" => $destination_station,
							"price" => (string) ((int) $item->price_ticket + $holiday_price + $extra_price + $piece_price),
							"holidayPrice" => $holiday_price,
							"extraPrice" => $extra_price,
							"piecePrice" => $piece_price,
							"carrier" => $bus->carrier,
							"markerHit" => $bus->marker_hit,
							"freeSeats" => $free_seat,
							"departure" => $departure_date,
							];

						}
					}
				}
			}
		}
	}

	usort($all_bus_ondate, function ($a, $b) {
		$price_a = (int) $a['price'];
		$price_b = (int) $b['price'];

		if ($price_a !== $price_b) {
			return $price_a <=> $price_b;   // дешёвые вверх
		}

		return strcmp($a['departureTime'], $b['departureTime']);  // равная цена — по времени
	});

	$result["allBusOnDate"] = $all_bus_ondate;

} else {
	$result = setError('Не верно указан параметр запроса', $result, 404);
}

