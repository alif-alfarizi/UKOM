# Google Sign-In Configuration

Google Sign-In uses the Android Credential Manager to obtain a Google ID token. Laravel verifies that token with Google's token information endpoint and issues the same Sanctum token used by password login.

## Google Cloud Console

1. Select or create a Google Cloud project and configure the OAuth consent screen.
2. Create an **Android OAuth client** for package `com.example.sportshop`. Add the SHA-1 certificate fingerprints for every build you distribute.
3. Create a **Web application OAuth client** in the same project. Its client ID is the audience used by the Android app and Laravel; a client secret is not needed for this flow.
4. For local debug builds, run `.\gradlew.bat signingReport` from the `frontend` directory. Register the `SHA1` shown for the `debug` variant. Register the release signing certificate fingerprint separately before publishing.

## Configure the app and backend

Set the Web application client ID in both places:

- Add `googleWebClientId=YOUR_WEB_CLIENT_ID` to `frontend\local.properties` (this file is ignored by version control), or pass `-PgoogleWebClientId=YOUR_WEB_CLIENT_ID` when building.
- Add `GOOGLE_CLIENT_ID=YOUR_WEB_CLIENT_ID` to `backend\.env`.
- From the `backend` directory, run `php artisan migrate` to add the nullable Google subject field without changing existing user records.

Do not put a Google client secret in the Android app or Laravel environment for this ID-token flow. Restart the Laravel server after changing `.env`, then rebuild and install the Android app.

The endpoint is `POST /api/login/google` with `{"id_token":"..."}`. It rejects invalid, expired, wrong-audience, or unverified-email tokens. New accounts are created with the `USER` role; existing users are matched by verified email and linked to the Google subject.
