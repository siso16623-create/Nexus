# Rôles et accès — CDC R13

Le prototype utilise exclusivement les sept profils métier du CDC :

| Code | Valeur technique | Libellé officiel |
|---|---|---|
| A1 | `student` | Étudiant |
| A2 | `teacher` | Enseignant |
| A3 | `ats` | Personnel ATS |
| N1 | `department_head` | Chef de département |
| N2 | `faculty_head` | Responsable de faculté |
| N3 | `rectorate` | Rectorat |
| N4 | `lab_director` | Directeur de laboratoire |

Aucun rôle `admin` n'est prévu. Le dossier technique `web/admin/` est conservé pour compatibilité des URL historiques : il ne constitue pas un profil utilisateur. La création des comptes est limitée au Rectorat dans cette version.

## Matrice CDC à appliquer
- Réservation : A2, A3, N1, N2, N3 ; N4 avec accès partiel aux laboratoires pédagogiques de son périmètre. A1 peut consulter les salles et le calendrier, mais ne peut pas demander une réservation.
- Gestion patrimoine et maintenance : A3, N1, N2, N3.
- Déclaration d'une panne : tout utilisateur connecté, y compris A1/A2/N4.
- Arbitrage entre départements : N2 ; le Rectorat N3 configure les règles et dispose de la vue globale.

## Limites techniques connues
Les rôles sont identifiés et les accès généraux sont filtrés côté serveur. Les étudiants A1 sont bloqués côté serveur sur le workflow de réservation ; les liens de réservation sont également masqués dans l’interface. Le rattachement effectif d'un compte à un département, une faculté ou un laboratoire n'est pas encore modélisé dans la base actuelle ; les restrictions de périmètre ne peuvent donc pas être considérées comme complètement appliquées. Les validations de réservation, la maintenance et l'API R2/R6 nécessitent les modules dédiés et leurs tests d'intégration.
