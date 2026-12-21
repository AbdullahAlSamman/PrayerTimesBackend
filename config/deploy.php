<?php

return [

    /*
     * Secret used by the CI deploy to run migrations after uploading a release
     * (POST /_deploy/migrate with "Authorization: Bearer <token>"). Shared hosting has no
     * SSH, so this is how migrations run automatically. The endpoint is disabled (404)
     * unless the token is at least 32 characters. Generate one with: openssl rand -hex 32
     */
    'token' => env('DEPLOY_TOKEN'),

];
