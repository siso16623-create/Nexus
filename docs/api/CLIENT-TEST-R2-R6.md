# Client de test API R13 (R2 / R6)

## 1. Créer un jeton de test

Connectez-vous à phpMyAdmin puis exécutez une seule fois :

```sql
UPDATE users SET api_token = SHA2(CONCAT(UUID(), RAND()), 256)
WHERE registration_number = 'DEMO-REC-001';
SELECT registration_number, api_token FROM users WHERE registration_number='DEMO-REC-001';
```

Copiez le jeton retourné. Ne le publiez pas dans Git.

## 2. Tester la disponibilité

```bash
curl -H "Authorization: Bearer VOTRE_JETON" \
 "http://localhost/UBMA-Smart-Rooms/web/api/v1/availability.php?room_id=1&start=2026-12-10%2008:00:00&end=2026-12-10%2010:00:00"
```

Réponse possible : `availability: free`, `occupied` ou `maintenance`.

## 3. Créer une réservation depuis R2

```bash
curl -X POST \
 -H "Authorization: Bearer VOTRE_JETON" \
 -H "Content-Type: application/json" \
 -H "Idempotency-Key: R2-COURS-TEST-001" \
 -d '{"room_id":1,"start_at":"2026-12-10 08:00:00","end_at":"2026-12-10 10:00:00","purpose":"Cours régulier de démonstration","usage_type":"regular_course","headcount":30,"source":"R2"}' \
 "http://localhost/UBMA-Smart-Rooms/web/api/v1/reservations.php"
```

Répéter la même requête avec la même clé retourne le même identifiant au lieu de créer un doublon. Utilisez une nouvelle clé pour une nouvelle demande.


## AP-01 — Salles attribuées par semestre

```bash
curl -H "Authorization: Bearer VOTRE_JETON" \
  "http://localhost/UBMA-Smart-Rooms/web/api/v1/assigned-rooms.php?semester=2026-S1"
```

Filtre département (uniquement dans le périmètre du jeton) : `&department_id=1`. La réponse contient le type, les capacités nominale/maximale/examen, le bâtiment, l'affectation et les équipements. Seules les affectations publiées sont retournées.

## AP-02 — Motif de disponibilité

La réponse de `availability.php` contient `availability`, `reason_code` et `reason`. Valeurs possibles : `free`, `occupied`, `maintenance`, `closed`, `holiday`, `vacation`. Les horaires du bâtiment sont consultés lorsqu'ils sont configurés ; l'absence de configuration d'horaires ne bloque pas la salle.

## AP-03 — Annuler une réservation (R2 ou R6)

Le même jeton API ne peut annuler que les réservations qu'il a créées avec la même source. L'annulation est journalisée ; une nouvelle tentative sur une réservation déjà annulée renvoie `idempotent_replay: true`.

```bash
curl -X POST \\
 -H "Authorization: Bearer VOTRE_JETON" \\
 -H "Content-Type: application/json" \\
 -H "Idempotency-Key: R6-ANNULATION-TEST-001" \\
 -d '{"action":"cancel","reservation_id":123,"source":"R6","reason":"Manifestation annulée"}' \\
 "http://localhost/UBMA-Smart-Rooms/web/api/v1/reservations.php"
```

Réponse attendue : `status: cancelled`. Remplacez `123` par l'identifiant retourné lors de la création, et gardez la même source (`R2` ou `R6`).

## AP-04 — Webhooks sortants d'indisponibilité (STEP 45)

R13 publie les événements `room.unavailable` lorsqu'une intervention bloquante rend une salle indisponible et `room.available` lorsque la dernière intervention bloquante est clôturée/levée. Chaque intégration reçoit uniquement ses propres livraisons si son URL et son secret sont configurés côté serveur.

Variables serveur (ne jamais exposer les secrets dans le dépôt ou le navigateur) :
- `R13_WEBHOOK_R2_URL` et `R13_WEBHOOK_R2_SECRET`
- `R13_WEBHOOK_R6_URL` et `R13_WEBHOOK_R6_SECRET`

Les URL doivent être HTTPS. Le corps JSON contient `event`, `occurred_at` (UTC ISO-8601) et `data` (identifiants/code de salle, faculté, motif et ticket). En-têtes : `X-R13-Event`, `X-R13-Delivery` et `X-R13-Signature: sha256=<HMAC-SHA256 du corps brut>`. Le destinataire doit vérifier la signature sur les octets exacts du corps avant de traiter l'événement et dédupliquer par `X-R13-Delivery`.

Appliquer `database/step45_webhook_outbox.sql`, puis planifier `php tools/webhooks.php --limit=50` toutes les minutes. Les livraisons sont persistées, tentées au plus six fois avec délai progressif (plafond 1 h), et les réponses HTTP 2xx marquent la livraison comme réussie. Sans URL/secret, aucun webhook n'est émis. Le worker requiert l'extension PHP cURL.
