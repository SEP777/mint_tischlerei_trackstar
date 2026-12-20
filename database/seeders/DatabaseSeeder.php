<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Inquiry;
use App\Models\TextTemplate;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Database\Seeder;

/** Beispieldaten. Fälligkeiten sind relativ zu heute, damit „überfällig“ immer etwas zeigt. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Läuft bei jedem Container-Start mit: jeden Teil nur einmal anlegen, nie doppelt.
        if (! TextTemplate::exists()) {
            foreach ([
                'Zurückrufen', 'Aufmaßtermin vereinbaren', 'Aufmaß vor Ort', 'Angebot schreiben',
                'Angebot nachfassen', 'Rückfrage an Kunden senden', 'Muster zeigen', 'Zuständigen festlegen',
            ] as $text) {
                TextTemplate::create(['text' => $text]);
            }
        }

        if (! Employee::exists()) {
            $this->seedEmployeesAndInquiries();
        }

        // Ein Login pro Mitarbeiter, z. B. sabine@tischlerei.test.
        // shortcut: gemeinsames Demo-Passwort „trackstar“ – für echten Betrieb pro Person setzen lassen.
        if (! User::exists()) {
            foreach (Employee::all() as $employee) {
                User::create([
                    'name' => $employee->name,
                    'email' => Str::slug($employee->name, '.').'@tischlerei.test',
                    'password' => 'trackstar',
                    'employee_id' => $employee->id,
                ]);
            }
        }
    }

    private function seedEmployeesAndInquiries(): void
    {
        $chef = Employee::create(['name' => 'Herr Brinkmann', 'role' => 'Inhaber']);
        $sabine = Employee::create(['name' => 'Sabine', 'role' => 'Büro']);
        Employee::create(['name' => 'Jana', 'role' => 'Büro']);
        $thomas = Employee::create(['name' => 'Thomas', 'role' => 'Monteur']);
        $kai = Employee::create(['name' => 'Kai', 'role' => 'Monteur']);

        $inquiries = [
            ['Familie Kowalski', '0171 2345678', null, 'Lindenweg 4, Oldenburg', 'telefon', 'Einbauschrank Dachschräge',
                'Ca. 3 m breit, weiß lackiert. Rückruf am besten nachmittags.', 'neu', $thomas, 'Zurückrufen, Aufmaßtermin vereinbaren', -2],
            ['Dr. Hansen', null, 'hansen@praxis-hansen.de', 'Marktplatz 2, Oldenburg', 'email', 'Empfangstheke Arztpraxis',
                'Neue Theke bis März, Budget ca. 8.000 €.', 'in_arbeit', $chef, 'Angebot schreiben', -1],
            ['Meyer, Jens', '0152 9876543', null, null, 'whatsapp', 'Haustür klemmt, Reparatur',
                'Foto an den Chef geschickt, Tür schleift unten.', 'neu', null, 'Zuständigen festlegen', 0],
            ['Petersen GmbH', null, 'einkauf@petersen.de', 'Industriestr. 17, Bad Zwischenahn', 'website', '10 Bürotische nach Maß',
                'Anfrage über Kontaktformular.', 'wartet', $sabine, 'Rückfrage Maße nachhalten', 0],
            ['Schulze, Anna', '0160 5554433', null, 'Am Deich 9, Rastede', 'telefon', 'Treppe sanieren, Eiche',
                null, 'in_arbeit', $thomas, 'Aufmaß vor Ort, 9:00 Uhr', 3],
            ['Wagner', '0176 1112233', null, null, 'whatsapp', 'Küchenfronten tauschen',
                null, 'in_arbeit', $chef, 'Musterfronten zeigen', 4],
            ['Becker', '0151 4440001', null, 'Birkenallee 1, Oldenburg', 'whatsapp', 'Fensterbänke innen',
                null, 'in_arbeit', $thomas, 'Holzmuster vorbeibringen', 5],
            ['Kita Sonnenschein', null, 'leitung@kita-sonnenschein.de', null, 'email', 'Garderobe mit 20 Fächern',
                null, 'neu', null, 'Zuständigen festlegen', 1],
            ['Hoffmann, Klaus', '0441 998877', null, null, 'persoenlich', 'Gartentor aus Lärche',
                'War in der Werkstatt, hat Skizze dagelassen.', 'in_arbeit', $kai, 'Angebot mit Chef abstimmen', 7],
            ['Lange', '0172 3332211', null, null, 'telefon', 'Parkett ausbessern',
                null, 'erledigt', $kai, 'Erledigt', -10],
        ];

        foreach ($inquiries as [$name, $phone, $email, $address, $channel, $subject, $description, $status, $employee, $nextStep, $dueInDays]) {
            $inquiry = Inquiry::create([
                'customer_name' => $name,
                'phone' => $phone,
                'email' => $email,
                'address' => $address,
                'channel' => $channel,
                'subject' => $subject,
                'description' => $description,
                'status' => $status,
                'employee_id' => $employee?->id,
                'next_step' => $nextStep,
                'due_date' => today()->addDays($dueInDays),
            ]);

            $inquiry->activities()->create([
                'employee_id' => $sabine->id,
                'text' => 'Anfrage erfasst per '.Inquiry::CHANNELS[$channel],
            ]);
        }
    }
}
