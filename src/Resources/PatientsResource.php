<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use DateTimeInterface;
use Kelver\Clinicorp\DTO\Appointment\Appointment;
use Kelver\Clinicorp\DTO\Appointment\AppointmentCollection;
use Kelver\Clinicorp\DTO\Patient\CreatePatientData;
use Kelver\Clinicorp\DTO\Patient\Patient;
use Kelver\Clinicorp\DTO\Patient\PatientEstimateTotalsQuery;
use Kelver\Clinicorp\DTO\Patient\PatientSearchQuery;
use Kelver\Clinicorp\Support\Date;
use Kelver\Clinicorp\Support\Identifier;
use Kelver\Clinicorp\Support\Payload;

final class PatientsResource extends AbstractResource
{
    public function get(#[\SensitiveParameter] int|string $patientId): Patient
    {
        self::assertIdentifier($patientId, 'Patient ID');

        $payload = $this->client->request(
            'GET',
            '/patient/get',
            query: [
                'subscriber_id' => $this->subscriberId(),
                'PatientId' => Identifier::forApi($patientId),
            ],
        );

        return Patient::fromArray(Payload::record($payload));
    }

    /**
     * Search by one or more identifying fields. Clinicorp can vary the response
     * shape depending on the criterion, so this remains raw until live-verified.
     */
    public function search(PatientSearchQuery $query): mixed
    {
        return $this->client->request(
            'GET',
            '/patient/get',
            query: $query->toQuery($this->subscriberId()),
        );
    }

    public function create(CreatePatientData $data): Patient
    {
        $payload = $this->client->request(
            'POST',
            '/patient/create',
            json: $data->toPayload($this->subscriberId()),
        );

        return Patient::fromArray(Payload::record($payload));
    }

    /** @return list<Patient> */
    public function birthdays(DateTimeInterface|string|null $date = null): array
    {
        $query = ['subscriber_id' => $this->subscriberId()];
        if ($date !== null) {
            $query['date'] = Date::ymd($date);
        }

        $payload = $this->client->request('GET', '/patient/birthdays', query: $query);

        return array_map(
            static fn (array $item): Patient => Patient::fromArray($item),
            Payload::records($payload),
        );
    }

    public function appointments(#[\SensitiveParameter] int|string $patientId): AppointmentCollection
    {
        self::assertIdentifier($patientId, 'Patient ID');

        $payload = $this->client->request(
            'GET',
            '/patient/list_appointments',
            query: ['PatientId' => Identifier::forApi($patientId)],
        );

        return new AppointmentCollection(array_map(
            static fn (array $item): Appointment => Appointment::fromArray($item),
            Payload::records($payload),
        ));
    }

    /**
     * Returns Clinicorp's estimate totals payload for a date range.
     * Response typing waits for live evidence because older copied docs conflict
     * with the recent endpoint semantics.
     */
    public function estimateTotals(PatientEstimateTotalsQuery $query): mixed
    {
        return $this->client->request(
            'GET',
            '/patient/list_estimates',
            query: $query->toQuery($this->subscriberId()),
        );
    }
}
