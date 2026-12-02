# Modules activables

Certaines fonctionnalités du thème sont des **modules optionnels**, activés agence par agence selon
l'offre souscrite. Le code est livré avec le thème, mais un module coupé ne produit **aucun**
markup, script ni requête.

| Clé | Module | Effet |
|---|---|---|
| `share` | Partage des annonces | Boutons WhatsApp, Facebook et « Copier le lien » sur les fiches de biens. |
| `search_ajax` | Recherche instantanée | Sur la page des biens, les résultats se mettent à jour sans rechargement. |
| `search_alert` | Alerte de recherche | Encart « Sauvegarder ma recherche » dans les résultats + formulaire `[wpis-form-search]`, transmis au logiciel avec e-mails. |

## Qui active quoi

L'activation est **réservée à l'intégrateur** : l'administrateur de l'agence ne voit pas la page.

- **Page d'options** : *Réglages du thème → Modules* (`wpis-theme-modules`), visible uniquement
  des comptes portant la capacité **`wpis_manage_modules`**. À attribuer en WP-CLI :

  ```bash
  wp user add-cap <login> wpis_manage_modules
  wp user remove-cap <login> wpis_manage_modules
  ```

  L'agence doit donc disposer de **son propre compte** administrateur, distinct de celui de
  l'intégrateur.

- **Constante** (prioritaire sur la page) dans `wp-config.php`, pour figer l'état côté serveur :

  ```php
  define( 'WPIS_MODULES', 'share,search_ajax' ); // ou array( 'share' ) ; '' = tout coupé
  ```

  Quand la constante est définie, la page l'indique et les cases sont ignorées.

## API

| Fonction / filtre | Rôle |
|---|---|
| `wpis_module_enabled( $key )` | `true` si le module est actif. À tester dans le code du module. |
| `wpis_get_enabled_modules()` | Clés des modules actifs (constante, sinon option `options_wpis_modules`). |
| `wpis_get_module_registry()` | Registre `key => { label, description }`. |
| filtre `wpis_module_registry` | Déclarer un module (thème enfant, extension). |
| filtre `wpis_module_enabled` | Dernier mot sur l'état d'un module. |
| filtre `wpis_modules_capability` | Changer la capacité requise (défaut `wpis_manage_modules`). |

L'état est lu directement dans l'option (`get_option`), sans passer par ACF : désactiver ACF ne
fait pas « réapparaître » un module.

## Module `search_alert` — alerte de recherche

Fichier `inc/search-alert.php`. Le plugin WP Immo Sync accepte la source `searchForm` sur
`admin-ajax.php?action=wpis_createContact` (transmission à Whise / Omnicasa), mais n'a ni
formulaire, ni shortcode pour ce cas, et ce point d'entrée n'envoie aucun e-mail. Le thème comble
ces manques **sans modifier le plugin** :

- **Shortcode `[wpis-form-search style="off" list-id="" submit=""]`** (partial
  `template-parts/search/alert-form.php`, mêmes classes que les formulaires du plugin). Critères :
  vente/location, type de bien, chambres minimum, budget, surface habitable, localités (villes des
  biens publiés → leurs codes postaux) et autres codes postaux ; puis coordonnées et consentement.
  Prérempli depuis les filtres `?wpis_*` de la recherche ; vierge sans paramètres.
- **Gabarit de page « Critères de recherche »** (`template-search-alert.php`) qui affiche le
  formulaire s'il n'est pas déjà dans le contenu.
- **Encart « Sauvegarder ma recherche »** (`template-parts/search/alert-cta.php`) dans les
  résultats quand des critères sont actifs, lien vers la page avec les filtres
  (`wpis_get_search_alert_url()`, filtre `wpis_search_alert_url`).
- **Traitement** : `assets/js/search-alert.js` envoie le JSON documenté par ImmoSync
  (`search.purpose` = `sell|rent`, `category` = `house|apartment|field|office|shop|industrial|garage`,
  `priceRange`, `rooms`, `zips`, `areaMin`, `areaMax`). Le thème écoute `wpis_createContact` en
  **priorité 5** et ne traite que `source = searchForm` (les autres sources restent au plugin) :
  1. anti-spam calqué sur le plugin : pot de miel (succès silencieux), horodatage signé (envoi
     trop rapide refusé), un envoi par minute et par IP, prénom = nom refusé ;
  2. transmission via `\WPIS\ImmosyncClient::createContact()` ;
  3. e-mails **toujours** envoyés : accusé de réception au visiteur et notification à l'agence
     (gabarits `recipient-email.html` / `client-email.html` du plugin, via
     `FormManager::sendTemplatedEmail()`, expéditeur et destinataire des réglages du plugin). Si
     la transmission échoue, la notification le signale pour un encodage manuel.

Le plugin déclare l'action connectée avec une espace (`wp_ajax_wpis_ createContact`) : sans le
thème, un visiteur connecté n'est pas traité. Le point d'entrée du thème couvre les deux cas.

Filtres : `wpis_search_alert_purposes`, `wpis_search_alert_categories`,
`wpis_search_alert_category_map`, `wpis_search_alert_map_purpose`, `wpis_search_alert_cities`,
`wpis_search_alert_payload`, `wpis_search_alert_min_seconds`, `wpis_search_alert_pre_sync`
(court-circuite la transmission : tests, mode essai). Action : `wpis_search_alert_processed`.
