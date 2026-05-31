<?php

namespace App\Console\Commands;

use App\Exceptions\MultipleFacesException;
use App\Exceptions\NoFaceDetectedException;
use App\Models\User;
use App\Services\FaceRecognitionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ReenrollFacesCommand extends Command
{
    protected $signature   = 'faces:reenroll';
    protected $description = 'Re-indexes existing S3 face photos into the configured Rekognition collection';

    public function handle(FaceRecognitionService $service): int
    {
        $users = User::whereNotNull('rekognition_face_id')->get();

        if ($users->isEmpty()) {
            $this->warn('No users with enrolled faces found.');
            return self::SUCCESS;
        }

        $this->info("Re-enrolling {$users->count()} user(s)...");
        $bar = $this->output->createProgressBar($users->count());
        $bar->start();

        $success = 0;
        $failed  = 0;

        foreach ($users as $user) {
            if (! Storage::disk('s3')->exists("faces/{$user->id}.jpg")) {
                $this->newLine();
                $this->warn("  [{$user->id}] {$user->name}: photo not found on S3, skipping.");
                $failed++;
                $bar->advance();
                continue;
            }

            try {
                $service->reindexFromS3($user);
                $success++;
            } catch (NoFaceDetectedException) {
                $this->newLine();
                $this->warn("  [{$user->id}] {$user->name}: no face detected.");
                $failed++;
            } catch (MultipleFacesException) {
                $this->newLine();
                $this->warn("  [{$user->id}] {$user->name}: multiple faces detected.");
                $failed++;
            } catch (\Throwable $e) {
                $this->newLine();
                $this->error("  [{$user->id}] {$user->name}: {$e->getMessage()}");
                $failed++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Done. Success: {$success} | Failed: {$failed}");

        return self::SUCCESS;
    }
}
