<?php

return [

    'key'    => env('AWS_ACCESS_KEY_ID'),
    'secret' => env('AWS_SECRET_ACCESS_KEY'),
    'region' => env('AWS_REGION', 'us-east-1'),

    's3_bucket' => env('AWS_BUCKET'),

    'rekognition_region'         => env('AWS_REKOGNITION_REGION', 'us-east-1'),
    'rekognition_collection_id' => env('AWS_REKOGNITION_COLLECTION_ID'),
    'rekognition_threshold'     => (float) env('AWS_REKOGNITION_THRESHOLD', 85),

];
