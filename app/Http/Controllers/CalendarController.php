<?php

namespace App\Http\Controllers;

use App\Models\Calendar;
use App\Models\User;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Sabre\VObject\Reader;

class CalendarController extends Controller
{
    private array $fields = [
        'name' => 'required|max:255',
        'url' => 'required',
        'color' => 'required|min:7|max:7',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {

        $calendars = Auth::user()->calendars();

        return view('calendars/index', compact('calendars'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $calendar = new Calendar();
        $calendar->color = "#3474ab";
        return view('calendars/edit', compact('calendar'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $calendar = Calendar::create($this->validateFields($request));

        return redirect()->route('calendars.index')
            ->with('success',__('Calendar created successfully.'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Calendar $calendar, Request $request)
    {
        if ($calendar->user_id != Auth::user()->getAuthIdentifier()){
            abort(403, 'Unauthorized action.');
        }

        return view('calendars/edit', compact('calendar'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Calendar $calendar)
    {
        if ($calendar->user_id != Auth::user()->getAuthIdentifier()){
            abort(403, 'Unauthorized action.');
        }

        $calendar->update($this->validateFields($request));

        return redirect()->route('calendars.index')
            ->with('success', __('Calendar updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Calendar $calendar)
    {
        if ($calendar->user_id != Auth::user()->getAuthIdentifier()){
            abort(403, __('Unauthorized action.'));
        }

        $calendar->delete();

        return redirect()->route('calendars.index')
            ->with('success', __('Calendar deleted successfully'));
    }

    private function validateFields(Request $request) : array
    {
        $validated = $request->validate($this->fields);
        $validated['user_id'] = Auth::user()->getAuthIdentifier();

        return $validated;
    }

    /**
     * Display the specified resource.
     */
    public function show(int $userId, Request $request)
    {
        $authorize = false;
        if ($user = User::where("id","=",$userId)->where("token", "=", $request->input("token"))->first()){
            $authorize = true;
        }

        if (!$authorize) {
            abort(403, 'Unauthorized action.');
        }

        $events = [];
        foreach ($user->calendars() as $calendar)
        {
            $events = array_merge($events, $this->readIcsFromHttp($calendar));
        }

        usort($events, function ($a, $b) {
            return $a['dtstart'] <=> $b['dtstart'];
        });

        $meteo = $this->meteo();
        return view('calendars/show', compact('events', 'meteo'));
    }

    private function readIcsFromHttp(Calendar $calendar)
    {
        $url = $calendar->url;
        if (Str::startsWith($url, 'webcal://')) {
            $url = Str::replaceFirst('webcal://', 'http://', $url);
        } elseif (Str::startsWith($url, 'webcals://')) {
            $url = Str::replaceFirst('webcals://', 'https://', $url);
        }

        $response = Http::get($url);

        if ($response->failed()) {
            throw new \Exception("Unable to get the ICS file - Set it public.");
        }

        $icsContent = $response->body();
        $vcalendar = Reader::read($icsContent);

        // Définir le fuseau horaire cible
		$timezone = new \DateTimeZone('Europe/Paris');
		$now = new DateTime('now', $timezone);
		$in10days = (new DateTime('now', $timezone))->modify('+10 days');
		
        $evenementsFiltres = [];

        if (isset($vcalendar->VEVENT)) {
            foreach ($vcalendar->VEVENT as $event) {
                $dtStartObj = $event->DTSTART->getDateTime();
				$dtEndObj = $event->DTEND ? $event->DTEND->getDateTime() : $dtStartObj;
				
				$dateStart = DateTime::createFromImmutable($dtStartObj)->setTimezone($timezone);
				$dateEnd = DateTime::createFromImmutable($dtEndObj)->setTimezone($timezone);

                if ($dateStart >= $now && $dateStart <= $in10days) {
                    $evenementsFiltres[] = [
                        'summary' => (string)$event->SUMMARY,
                        'dtstart' => $dateStart,
                        'dt' => __($dateStart->format('l')) . $dateStart->format(' H:i'),
                        'color' => $calendar->color,
                    ];
                } else {
                    if ($now >= $dateStart && $now <= $dateEnd) {
                        $evenementsFiltres[] = [
                            'summary' => (string)$event->SUMMARY,
                            'dtstart' => $now,
                            'dt' => __($dateStart->format('l')) . $dateStart->format(' H:i'),
                            'color' => $calendar->color,
                        ];
                    }
                }
            }
        }

        return $evenementsFiltres;
    }

    private function meteo()
    {
        $url = "https://api.open-meteo.com/v1/forecast?latitude=47.216671&longitude=-1.550000&daily=weather_code,temperature_2m_max,temperature_2m_min&timezone=Europe/Paris";

        $json = file_get_contents($url);

        if ($json === false) {
            die("Unable to get weather.");
        }

        $data = json_decode($json, true);
        foreach ($data['daily']['weather_code'] as $index => $code)
        {
            $data['daily']['weather_code'][$index] = $this->getDescriptionMeteo($code);
        }

        foreach ($data['daily']['time'] as $index => $code)
        {
            $dateTime = new DateTime($data['daily']['time'][$index]);
            $data['daily']['time'][$index] = __($dateTime->format("l"));
        }

        return $data;
    }

    private function getDescriptionMeteo($code) {
        $codes = [
            0 => '☀️ ',
            1 => '🌤️ ', 2 => '⛅ ', 3 => '☁️ ',
            45 => '🌫️ ', 48 => '🌫️ ',
            51 => '🌧️ ', 53 => '🌧️ ', 55 => '🌧️ ',
            61 => '🌧️ ', 63 => '🌧️ ', 65 => '🌧️ ',
            71 => '❄️ ', 73 => '❄️ ', 75 => '❄️ ',
            80 => '🌦️ ', 81 => '🌦️ ', 82 => '🌦️ ',
            95 => '⛈️ ', 96 => '⛈️ '
        ];
        return $codes[$code] ?? '🔮 ';
    }
}
