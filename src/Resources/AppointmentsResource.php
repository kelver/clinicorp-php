<?php

declare(strict_types=1);

namespace Kelver\Clinicorp\Resources;

use Kelver\Clinicorp\DTO\Appointment\Appointment;
use Kelver\Clinicorp\DTO\Appointment\AppointmentCategory;
use Kelver\Clinicorp\DTO\Appointment\AppointmentCollection;
use Kelver\Clinicorp\DTO\Appointment\AppointmentInfoQuery;
use Kelver\Clinicorp\DTO\Appointment\AppointmentMutationResult;
use Kelver\Clinicorp\DTO\Appointment\AppointmentStatus;
use Kelver\Clinicorp\DTO\Appointment\AvailableTimesQuery;
use Kelver\Clinicorp\DTO\Appointment\CreateAppointmentData;
use Kelver\Clinicorp\DTO\Appointment\CreateOnlineSchedulingData;
use Kelver\Clinicorp\DTO\Appointment\ListAppointmentsQuery;
use Kelver\Clinicorp\DTO\Appointment\OnlineAvailableDaysQuery;
use Kelver\Clinicorp\DTO\Appointment\OnlineAvailableTimesQuery;
use Kelver\Clinicorp\DTO\Appointment\OnlineSchedulingResult;
use Kelver\Clinicorp\DTO\Appointment\ScheduleOccupation;
use Kelver\Clinicorp\DTO\Appointment\ScheduleOccupationCollection;
use Kelver\Clinicorp\DTO\Appointment\ScheduleOccupationQuery;
use Kelver\Clinicorp\Exceptions\ValidationException;
use Kelver\Clinicorp\Support\Identifier;
use Kelver\Clinicorp\Support\Payload;

final class AppointmentsResource extends AbstractResource
{
    public function list(ListAppointmentsQuery $query): AppointmentCollection
    {
        $payload = $this->client->request(
            'GET',
            '/appointment/list',
            query: $query->toQuery($this->subscriberId()),
        );

        return new AppointmentCollection(array_map(
            static fn (array $item): Appointment => Appointment::fromArray($item),
            Payload::records($payload),
        ));
    }

    /**
     * Retrieve one appointment/online scheduling record.
     * Clinicorp's current integration contract requires the public booking code link.
     */
    public function get(
        #[\SensitiveParameter] int|string $appointmentId,
        #[\SensitiveParameter] string $codeLink,
    ): Appointment {
        self::assertIdentifier($appointmentId, 'Appointment ID');
        if (trim($codeLink) === '') {
            throw new ValidationException('Clinicorp online scheduling code link is required to get an appointment.');
        }

        $payload = $this->client->request(
            'GET',
            '/appointment/get_appointment',
            query: [
                'subscriber_id' => $this->subscriberId(),
                'code_link' => $codeLink,
                'id' => Identifier::forApi($appointmentId),
            ],
        );

        return Appointment::fromArray(Payload::record($payload));
    }

    /**
     * Aggregate appointment indicators for a date range.
     * Response fields remain raw until they are observed live.
     */
    public function info(AppointmentInfoQuery $query): mixed
    {
        return $this->client->request(
            'GET',
            '/appointment/list_info',
            query: $query->toQuery($this->subscriberId()),
        );
    }

    /**
     * Direct internal-calendar create.
     *
     * Clinicorp can return HTTP 200 without an appointment ID for an
     * application-level outcome such as `PatientNameAlreadyExists`. For
     * backward compatibility this method still returns Appointment and does not
     * start throwing on those 200 responses. Scalar result payloads are retained
     * as `raw['Result']` so callers can distinguish a semantic failure from a
     * successful create by checking `$appointment->id` and `$appointment->raw`.
     */
    public function create(CreateAppointmentData $data): Appointment
    {
        $payload = $this->client->request(
            'POST',
            '/appointment/create_appointment_by_api',
            json: $data->toPayload(),
        );

        return Appointment::fromArray(self::createRecord($payload));
    }

    public function createOnlineScheduling(CreateOnlineSchedulingData $data): OnlineSchedulingResult
    {
        $payload = $this->client->request(
            'POST',
            '/appointment/create_online_scheduling',
            json: $data->toPayload(),
        );

        return OnlineSchedulingResult::fromArray(Payload::record($payload));
    }

    /**
     * Reads free slots by professional + clinic. Clinicorp exposes this under
     * `/business/list_available_times`; recent 2026 contract evidence does not
     * send subscriber_id to this endpoint.
     *
     * @return mixed Raw upstream availability payload until its response schema is live-verified.
     */
    public function availableTimes(AvailableTimesQuery $query): mixed
    {
        return $this->client->request(
            'GET',
            '/business/list_available_times',
            query: $query->toQuery(),
        );
    }

    /**
     * Public/online-booking day availability by Clinicorp code_link.
     * This is intentionally separate from internal clinic/professional availability.
     */
    public function availableDays(OnlineAvailableDaysQuery $query): mixed
    {
        return $this->client->request(
            'GET',
            '/appointment/get_avaliable_days',
            query: $query->toQuery($this->subscriberId()),
        );
    }

    /**
     * Public/online-booking time availability for one day by Clinicorp code_link.
     */
    public function onlineAvailableTimes(OnlineAvailableTimesQuery $query): mixed
    {
        return $this->client->request(
            'GET',
            '/appointment/get_avaliable_times_calendar',
            query: $query->toQuery($this->subscriberId()),
        );
    }

    public function confirm(#[\SensitiveParameter] int|string $appointmentId): AppointmentMutationResult
    {
        self::assertIdentifier($appointmentId, 'Appointment ID');

        $payload = $this->client->request(
            'POST',
            '/appointment/confirm_appointment',
            json: [
                'subscriber_id' => $this->subscriberId(),
                'id' => Identifier::forApi($appointmentId),
            ],
        );

        return AppointmentMutationResult::fromPayload($payload);
    }

    public function cancel(#[\SensitiveParameter] int|string $appointmentId): AppointmentMutationResult
    {
        self::assertIdentifier($appointmentId, 'Appointment ID');

        $payload = $this->client->request(
            'POST',
            '/appointment/cancel_appointment',
            json: [
                'subscriber_id' => $this->subscriberId(),
                'id' => Identifier::forApi($appointmentId),
            ],
        );

        return AppointmentMutationResult::fromPayload($payload);
    }

    public function changeStatus(
        #[\SensitiveParameter] int|string $appointmentId,
        #[\SensitiveParameter] int|string $statusId,
    ): AppointmentMutationResult {
        self::assertIdentifier($appointmentId, 'Appointment ID');
        self::assertIdentifier($statusId, 'Appointment status ID');

        $payload = $this->client->request(
            'GET',
            '/appointment/change_status',
            query: [
                'id' => Identifier::forApi($appointmentId),
                'status_id' => Identifier::forApi($statusId),
            ],
        );

        return AppointmentMutationResult::fromPayload($payload);
    }

    /** @return list<AppointmentStatus> */
    public function statuses(): array
    {
        $payload = $this->client->request(
            'GET',
            '/appointment/status_list',
            query: ['subscriber_id' => $this->subscriberId()],
        );

        return array_map(
            static fn (array $item): AppointmentStatus => AppointmentStatus::fromArray($item),
            Payload::records($payload),
        );
    }

    /** @return list<AppointmentCategory> */
    public function categories(): array
    {
        $payload = $this->client->request('GET', '/appointment/list_categories');

        return array_map(
            static fn (array $item): AppointmentCategory => AppointmentCategory::fromArray($item),
            Payload::records($payload),
        );
    }

    public function occupation(ScheduleOccupationQuery $query): ScheduleOccupationCollection
    {
        $payload = $this->client->request(
            'GET',
            '/appointment/schedule_occupation',
            query: $query->toQuery($this->subscriberId()),
        );

        return new ScheduleOccupationCollection(array_map(
            static fn (array $item): ScheduleOccupation => ScheduleOccupation::fromArray($item),
            Payload::records($payload),
        ));
    }

    /** @return array<string,mixed> */
    private static function createRecord(mixed $payload): array
    {
        $record = Payload::record($payload);
        if ($record !== []) {
            return $record;
        }

        if (is_string($payload) && trim($payload) !== '') {
            return ['Result' => $payload];
        }

        if (is_array($payload) && count($payload) === 1) {
            $value = reset($payload);
            if (is_string($value) && trim($value) !== '') {
                return ['Result' => $value];
            }
        }

        return [];
    }
}
