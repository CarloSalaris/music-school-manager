<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class StudentFactory extends Factory
{
    /** Younger students have no email or phone of their own: the referente's are used */
    private const OWN_CONTACT_AGE = 14;

    /** Italian mobile prefixes */
    private const MOBILE_PREFIXES = [
        '320',
        '324',
        '327',
        '328',
        '329',
        '330',
        '333',
        '334',
        '335',
        '338',
        '339',
        '340',
        '342',
        '345',
        '346',
        '347',
        '348',
        '349',
        '351',
        '366',
        '380',
        '388',
        '389',
        '391',
        '392',
        '393',
    ];

    /**
     * The school is in Milan: students come from the city and nearby towns.
     * Each town with its real CAP; Milan has one per postal zone.
     */
    private const TOWNS = [
        'Milano' => [
            '20121',
            '20122',
            '20123',
            '20124',
            '20125',
            '20126',
            '20127',
            '20128',
            '20129',
            '20131',
            '20132',
            '20133',
            '20134',
            '20135',
            '20136',
            '20137',
            '20138',
            '20139',
            '20141',
            '20142',
            '20143',
            '20144',
            '20145',
            '20146',
            '20147',
            '20148',
            '20149',
            '20151',
            '20152',
            '20153',
            '20154',
            '20155',
            '20156',
            '20157',
            '20158',
            '20159',
            '20161',
            '20162',
        ],
        'Sesto San Giovanni' => ['20099'],
        'Cinisello Balsamo' => ['20092'],
        'Cologno Monzese' => ['20093'],
        'Bresso' => ['20091'],
        'Novate Milanese' => ['20026'],
        'Bollate' => ['20021'],
        'Rho' => ['20017'],
        'Corsico' => ['20094'],
        'Rozzano' => ['20089'],
        'San Donato Milanese' => ['20097'],
        'Cernusco sul Naviglio' => ['20063'],
    ];

    /** Street names found in almost every Italian town */
    private const STREETS = [
        'Via Roma',
        'Via Garibaldi',
        'Via Mazzini',
        'Via Cavour',
        'Via Dante Alighieri',
        'Via Giacomo Matteotti',
        'Via Guglielmo Marconi',
        'Via Antonio Gramsci',
        'Via Giuseppe Verdi',
        'Via XX Settembre',
        'Via IV Novembre',
        'Via della Libertà',
        'Via Don Giovanni Minzoni',
        'Via dei Mille',
        'Via Aldo Moro',
        'Via Cesare Battisti',
        'Piazza della Repubblica',
        'Viale Europa',
        'Via Alessandro Manzoni',
        'Via Leonardo da Vinci',
    ];

    /** Addresses handed out so far: two students can share a name, not an email */
    private static array $usedEmails = [];

    public function definition(): array
    {
        $dataNascita = Carbon::instance($this->faker->dateTimeBetween('-60 years', '-5 years'));
        $age = $dataNascita->age;
        $hasOwnContact = $age >= self::OWN_CONTACT_AGE;

        $nome = $this->faker->firstName();
        $cognome = $this->surname();

        // A minor's referente is a parent; a few adults have a support
        // administrator. The school contacts the referente whenever there is one
        $relazione = match (true) {
            $age < Student::ADULT_AGE => $this->faker->randomElement(['madre', 'padre']),
            $this->faker->boolean(5) => 'amministratore di sostegno',
            default => null,
        };
        $referenteNome = $this->faker->firstName(match ($relazione) {
            'madre' => 'female',
            'padre' => 'male',
            default => null,
        });
        // In Italy a mother keeps her own surname
        $referenteCognome = $relazione === 'padre' ? $cognome : $this->surname();

        $citta = $this->faker->randomElement(array_keys(self::TOWNS));

        return [
            'nome' => $nome,
            'cognome' => $cognome,
            'email' => $hasOwnContact ? $this->email($nome, $cognome) : null,
            'telefono' => $hasOwnContact ? $this->mobile() : null,
            'data_nascita' => $dataNascita->format('Y-m-d'),
            'codice_fiscale' => strtoupper($this->faker->bothify('??????##?##?###?')),
            'indirizzo' => $this->faker->randomElement(self::STREETS).' '.$this->faker->numberBetween(1, 150),
            'citta' => $citta,
            'cap' => $this->faker->randomElement(self::TOWNS[$citta]),
            'referente_nome' => $relazione ? $referenteNome : null,
            'referente_cognome' => $relazione ? $referenteCognome : null,
            'referente_relazione' => $relazione,
            'referente_telefono' => $relazione ? $this->mobile() : null,
            'referente_email' => $relazione ? $this->email($referenteNome, $referenteCognome) : null,
            'contatto_referente' => $relazione !== null,
            'attivo' => $this->faker->boolean(85),
            'note' => $this->faker->optional()->sentence(),
        ];
    }

    /** Faker's it_IT list has "D'angelo" and "De rosa": capitalize every part */
    private function surname(): string
    {
        return ucwords($this->faker->lastName(), " '");
    }

    /** e.g. "347 123 4567" */
    private function mobile(): string
    {
        return $this->faker->randomElement(self::MOBILE_PREFIXES).' '.$this->faker->numerify('### ####');
    }

    /** Built from the name, on the domains reserved for examples (RFC 2606) */
    private function email(string $nome, string $cognome): string
    {
        $n = Str::slug($nome, '');
        $c = Str::slug($cognome, '');
        $local = $this->faker->randomElement(["$n.$c", "{$n[0]}.$c", "$n$c", "$c.$n"]);
        $domain = $this->faker->randomElement(['example.com', 'example.org', 'example.net']);

        $email = "$local@$domain";
        for ($i = 2; in_array($email, self::$usedEmails, true); $i++) {
            $email = "$local$i@$domain";
        }
        self::$usedEmails[] = $email;

        return $email;
    }
}
