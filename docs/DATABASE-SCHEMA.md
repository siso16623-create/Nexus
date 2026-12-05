# Schéma de la base de données R13

Diagramme Mermaid (rendu automatique sur GitHub/GitLab ou sur https://mermaid.live — copier le bloc).

```mermaid
erDiagram
  faculties ||--o{ buildings : contient
  buildings ||--o{ rooms : contient
  departments ||--o{ rooms : "rattache"
  departments ||--o{ users : "membre"
  rooms ||--o{ room_equipment : "équipée de"
  equipment ||--o{ room_equipment : ""
  rooms ||--o{ reservations : "est réservée"
  users ||--o{ reservations : "demande"
  rooms ||--o{ maintenance_tickets : "signalée"
  users ||--o{ maintenance_tickets : "déclare"
  maintenance_tickets ||--o{ maintenance_timeline : "historique"
  rooms ||--o{ room_tech : "équipements techniques"
  users ||--o{ notifications : "reçoit"
  users ||--o{ audit_log : "agit"
  maintenance_contracts ||--o{ contract_rooms : couvre
  rooms ||--o{ contract_rooms : "sous contrat"
  maintenance_contracts ||--o{ contract_checks : "historique"
  maintenance_contracts ||--o{ contract_reminders : "rappels"
  buildings ||--o| property_info : "fiche patrimoine"
  rooms ||--o| property_info : "fiche patrimoine"
  rooms { int id PK
    int building_id FK
    int department_id FK
    string code UK
    enum room_type
    int capacity_nominal
    int capacity_max
    enum status "available|maintenance"
    string block_name }
  reservations { int id PK
    int room_id FK
    int user_id FK
    datetime start_at
    datetime end_at
    enum status "pending|approved|rejected|cancelled|arbitration"
    enum usage_type
    int priority_rank "1..5"
    int headcount
    string source "ui|R2|R6"
    char series_id
    char qr_token UK
    bool escalated }
  maintenance_tickets { int id PK
    string ticket_number UK
    int room_id FK
    int reporter_id FK
    enum urgency
    enum status
    int progress
    string provider
    decimal quote_amount
    decimal final_cost
    enum budget_status "none|approved|rejected"
    string budget_ref }
  property_info { enum unit_type PK "faculty|building|block|floor|room"
    string unit_key PK
    decimal surface_m2
    int year_built
    enum condition_state
    decimal estimated_value
    decimal works_budget
    string plan_path }
  audit_log { bigint id PK
    int actor_id FK
    string entity
    int entity_id
    string action
    timestamp created_at "ms" }
  users { int id PK
    string role "student|teacher|ats|department_head|faculty_head|rectorate|lab_director"
    int department_id FK
    string api_token }
```

## Contraintes de cohérence
- **Aucun chevauchement** : `SELECT … FOR UPDATE` sur la ligne `rooms` puis contrôle de chevauchement dans la même transaction (`r13_book`).
- **Idempotence API** : clé `Idempotency-Key` conservée dans `reservations.decision_reason`.
- **Journal** : toute validation, arbitrage, annulation, ticket et décision R7 écrit une ligne `audit_log` horodatée à la milliseconde.

## Tables ajoutées par la migration CDC R13 V2.0

- `academic_semesters` : calendrier des semestres.
- `room_assignments` : attribution d'une salle à un département ou conservation par la faculté pour un semestre.
- `room_assignment_slots` : créneaux hebdomadaires partagés, notamment pour les amphithéâtres.
- `inventory_items` : mobilier et biens inventoriés avec numéro commun R7.
- `inventory_movements` : historique horodaté des déplacements des biens.
- `university_calendar_events` : jours fériés, vacances, examens et période de Ramadan.
- `building_opening_hours` : horaires d'ouverture par bâtiment et jour de semaine.

La migration ajoute également `users.ats_function`, `users.faculty_id`, `departments.faculty_id`, `rooms.capacity_exam`, `reservations.actual_usage` et les métadonnées d'échéance/escalade/affectation de `maintenance_tickets`.
