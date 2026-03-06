<?php

namespace App\Services;

use App\Models\SchoolEvent;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class CalComService
{
    private Client $client;
    private string $apiKey;
    private string $apiUrl;
    private ?int $eventTypeId;

    public function __construct()
    {
        $this->apiKey = config('calcom.api_key');
        $this->apiUrl = config('calcom.api_url', 'https://api.cal.com/v2');
        $this->eventTypeId = config('calcom.event_type_id');

        $this->client = new Client([
            'base_uri' => $this->apiUrl,
            'timeout' => 30,
            'headers' => [
                'Authorization' => "Bearer {$this->apiKey}",
                'Content-Type' => 'application/json',
                'cal-api-version' => '2024-08-13',
            ],
        ]);
    }

    /**
     * Create a booking on Cal.com for a school event.
     */
    public function createBooking(array $eventData): array
    {
        try {
            $response = $this->client->post('/bookings', [
                'json' => $eventData,
            ]);

            return json_decode($response->getBody()->getContents(), true);
        } catch (GuzzleException $e) {
            Log::error('Cal.com createBooking failed', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * List all bookings from Cal.com.
     */
    public function listBookings(): array
    {
        try {
            $response = $this->client->get('/bookings');
            return json_decode($response->getBody()->getContents(), true);
        } catch (GuzzleException $e) {
            Log::error('Cal.com listBookings failed', ['error' => $e->getMessage()]);
            return ['data' => []];
        }
    }

    /**
     * Cancel a booking on Cal.com.
     */
    public function cancelBooking(string $bookingUid): array
    {
        try {
            $response = $this->client->delete("/bookings/{$bookingUid}");
            return json_decode($response->getBody()->getContents(), true);
        } catch (GuzzleException $e) {
            Log::error('Cal.com cancelBooking failed', ['error' => $e->getMessage(), 'uid' => $bookingUid]);
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    /**
     * Sync a SchoolEvent to Cal.com and persist the booking UID.
     */
    public function syncSchoolEvent(SchoolEvent $event): bool
    {
        // If already synced, cancel old booking first
        if ($event->calcom_event_id) {
            $this->cancelBooking($event->calcom_event_id);
        }

        $startDateTime = $event->event_date->format('Y-m-d') . 'T' . ($event->start_time ?? '08:00:00');
        $endDateTime = $event->event_date->format('Y-m-d') . 'T' . ($event->end_time ?? '09:00:00');

        try {
            $result = $this->createBooking([
                'eventTypeId' => $this->eventTypeId,
                'start' => $startDateTime,
                'end' => $endDateTime,
                'attendee' => [
                    'name' => $event->school->name ?? 'School Event',
                    'email' => $event->school->email ?? config('mail.from.address'),
                    'timeZone' => 'Africa/Nairobi',
                ],
                'metadata' => [
                    'schoolEventId' => $event->id,
                    'type' => $event->type,
                    'location' => $event->location,
                    'description' => $event->description,
                ],
            ]);

            $uid = $result['data']['uid'] ?? null;

            if ($uid) {
                $event->update([
                    'calcom_event_id' => $uid,
                    'synced_at' => now(),
                ]);
                return true;
            }

            return false;
        } catch (GuzzleException $e) {
            Log::error('CalCom syncSchoolEvent failed', ['event' => $event->id, 'error' => $e->getMessage()]);
            return false;
        }
    }
}
