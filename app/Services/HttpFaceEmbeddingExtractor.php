<?php

namespace App\Services;

use App\Contracts\Services\FaceEmbeddingExtractorInterface;
use App\Exceptions\MultipleFacesException;
use App\Exceptions\NoFaceDetectedException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class HttpFaceEmbeddingExtractor implements FaceEmbeddingExtractorInterface
{
    private string $baseUrl;

    private string $apiKey;

    private int $timeout;

    private int $connectTimeout;

    public function __construct()
    {
        $this->baseUrl        = rtrim(config('services.face_service.url'), '/');
        $this->apiKey         = config('services.face_service.key');
        $this->timeout        = (int) config('services.face_service.timeout', 15);
        $this->connectTimeout = (int) config('services.face_service.connect_timeout', 5);
    }

    /**
     * Extract a face embedding by calling the Python face service /embed endpoint.
     *
     * @return float[] 128-dimensional embedding vector.
     *
     * @throws NoFaceDetectedException
     * @throws MultipleFacesException
     */
    public function extract(string $imagePath): array
    {
        $content = Storage::disk('local')->get($imagePath);

        if ($content === null) {
            throw new \RuntimeException("Image file not found at path: {$imagePath}");
        }

        $response = Http::withHeaders(['X-Face-Service-Key' => $this->apiKey])
            ->timeout($this->timeout)
            ->connectTimeout($this->connectTimeout)
            ->attach('file', $content, basename($imagePath))
            ->post("{$this->baseUrl}/embed");

        if ($response->successful()) {
            $embedding = $response->json('embedding');

            if (! is_array($embedding) || count($embedding) !== 128) {
                throw new \RuntimeException('Face service returned invalid embedding.');
            }

            return $embedding;
        }

        $detail = $response->json('detail') ?? '';

        match ($detail) {
            'no_face_detected'        => throw new NoFaceDetectedException(),
            'multiple_faces_detected' => throw new MultipleFacesException(),
            default                   => throw new \RuntimeException(
                "Face service error [{$response->status()}]: $detail"
            ),
        };
    }
}
