<?php

namespace ProcessWire;

if ($input->get['departure'] && $input->get['idbus'] && $input->get['idroute']) {

	$departure_date = $input->get['departure'];
	$id_bus = $input->get['idbus'];
	$id_route = $input->get['idroute'];

	$bus = $pages->get("template=buses_item, id=" . $id_bus);
	$routeparam = [];

	$date_exp = explode("-", $departure_date);
	$month = $date_exp[1] ?? '';
	$day = $date_exp[2] ?? '';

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

		if ((string) $ec_item->month !== (string) $month) continue;

		$arr_extra_days = explode(',', $ec_item->days);
		foreach ($arr_extra_days as $ec_day) {
			if (trim($ec_day) === (string) $day) {
				$extra_price = (int) $ec_item->extra_price;
				break 2;
			}
		}
	}

	$bus_tickets_ondate = $pages->find("template=purchased_tickets, id_bus=" . $id_bus . ", date_depart=" . $departure_date . "");
	$count_tickets = count($bus_tickets_ondate);
	$max_seat = 53;
	$free_seat = $max_seat - $count_tickets;

	$table_bus = $bus->table_price;
	$route = $table_bus->get("id=" . $id_route);

	// Наценка по календарю отрезков для этого маршрута
	$piece_price = 0;
	foreach ($bus->extra_calendar_piece as $ep_item) {
		if (!$ep_item->days || !$ep_item->month) continue;

		if ((string) $ep_item->month !== (string) $month) continue;

		if (trim((string) $ep_item->name_station) !== trim((string) $route->name_station)) continue;
		if (trim((string) $ep_item->name_station_finish) !== trim((string) $route->name_station_finish)) continue;

		$arr_piece_days = explode(',', $ep_item->days);
		foreach ($arr_piece_days as $ep_day) {
			if (trim($ep_day) === (string) $day) {
				$piece_price = (int) $ep_item->extra_price;
				break 2;
			}
		}
	}

	$departure = $route->name_station;
	$departure_point = mb_substr($departure, 0, mb_strlen($departure, 'UTF-8') - 5, 'UTF-8'); 
	$departure_time = mb_substr($departure, -5, null, 'UTF-8');
	$departure_station = $route->departure_station;
	$all_station_start = $bus->station_start;
	$id_station_start = 0;
	foreach ($all_station_start as $station_start) {
		if (strpos($station_start->title, $departure_station) !== false) {
		    $id_station_start = $station_start->id;
		}
	}

	$destination = $route->name_station_finish;
	$destination_point = mb_substr($destination, 0, mb_strlen($destination, 'UTF-8') - 5, 'UTF-8');
	$destination_time = mb_substr($destination, -5, null, 'UTF-8');
	$destination_station = $route->destination_station;
	$all_station_finish = $bus->station_finish;
	$id_station_finish = 0;
	foreach ($all_station_finish as $station_finish) {
		if (strpos($station_finish->title, $destination_station) !== false) {
		    $id_station_finish = $station_finish->id;
		}
	}

	$carrier_email = $bus->email;

	$routeparam[] = [
	"id" => $id_bus,
	"idRoute" => $id_route,
	"name" => $departure_point . ' - ' . $destination_point,
	"departurePoint" => $departure_point,
	"departureTime" => $departure_time,
	"departureStation" => $departure_station,
	"idStationStart" => $id_station_start,
	"travelTime" => $route->travel_time,
	"nextDay" => $route->next_day,
	"destinationPoint" => $destination_point,
	"destinationTime" => $destination_time,
	"destinationStation" => $destination_station,
	"idStationFinish" => $id_station_finish,
	"price" => (string) ((int) $route->price_ticket + $holiday_price + $extra_price + $piece_price),
	"holidayPrice" => $holiday_price,
	"extraPrice" => $extra_price,
	"piecePrice" => $piece_price,
	"carrier" => $bus->carrier,
	"freeSeats" => $free_seat,
	"departure" => $departure_date,
	"carrierEmail" => $carrier_email,
	];

	$result["routeparam"] = $routeparam;

} else {
	$result = setError('Не достаточно параметров для запроса', $result, 404);
}

