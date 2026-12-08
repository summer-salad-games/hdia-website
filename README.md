# HDIA · Site vitrine WordPress

Site local en français et en anglais pour **STE HDIA de charpenterie et tuyauterie métallique**. Le thème et l’extension sont compatibles avec l’environnement local WordPress 7.1.5, PHP 8.5.13 et MySQL 8.4.13.

## Aperçu local

- [Accueil en français](http://127.0.0.1:8000/)
- [English homepage](http://127.0.0.1:8000/?lang=en)
- [Entreprise](http://127.0.0.1:8000/entreprise/)
- [Expertises](http://127.0.0.1:8000/expertises/)
- [Tous les projets](http://127.0.0.1:8000/projets/)
- [Site HDIA · Projets](http://127.0.0.1:8000/wp-admin/edit.php?post_type=hdia_project)
- [Site HDIA · Contenu](http://127.0.0.1:8000/wp-admin/edit.php?post_type=hdia_project&page=hdia-showcase)

## Modifier le contenu

Un compte **Éditeur** peut gérer les projets, importer leurs photos dans la médiathèque et enregistrer les textes du site.

Dans l’administration WordPress, ouvrez **Site HDIA → Projets**, puis cliquez sur **Ajouter un projet**. Renseignez le titre, le contenu et l’extrait en français dans l’éditeur. Dans **Informations du projet · FR / EN**, indiquez le lieu, l’année, le domaine, puis le titre, le résumé et la description en anglais. Ajoutez la photo depuis la médiathèque avec **Photo du projet**. Publiez le projet. Les quatre premiers projets de l’archive s’affichent sur l’accueil.

Pour ordonner les projets, ouvrez **Site HDIA → Projets**, puis utilisez **Modification rapide** et renseignez **Ordre** (ou **Order**, selon la langue de l’administration). Les positions positives passent en premier, de la plus petite à la plus grande. Les projets à 0 et ceux à position égale sont classés du plus récent au plus ancien. La colonne **Ordre d’affichage** indique la position dans WordPress.

Chaque projet contient les deux versions linguistiques. Les champs français servent de repli lorsqu’une traduction est vide. Dans le panneau du projet, saisissez une intervention par ligne dans **Périmètre des travaux** et une paire `Libellé | Valeur` par ligne dans **Repères techniques**.

Utilisez **Site HDIA → Contenu** pour modifier les textes de l’accueil, des pages Expertises et Entreprise, ainsi que les coordonnées. Les liens de contact ouvrent le téléphone ou la messagerie du visiteur.

## Réinstaller le site local

Copiez les deux répertoires dans une installation WordPress locale existante, puis exécutez le script d’installation depuis ce dépôt.

```sh
rsync -a wp-content/themes/hdia/ /Users/aziz/wordpress/wp-content/themes/hdia/
rsync -a wp-content/plugins/hdia-projects/ /Users/aziz/wordpress/wp-content/plugins/hdia-projects/
php tools/install-local.php /Users/aziz/wordpress
```

Le script active le thème et l’extension, configure la page d’accueil au premier lancement et ajoute les pages Expertises et Entreprise ainsi que les quatre projets de démo. Sur une installation existante, le script ajoute les études de cas aux références de démo. Il actualise les descriptions et les photos de démo encore d’origine et conserve les modifications éditoriales. Le script exige une adresse locale.

## Déployer la démo sur le Raspberry Pi

Depuis le dépôt sur le Mac, vérifiez l’export puis lancez le déploiement avec votre accès SSH au Pi.

```sh
./tools/deploy-pi.sh --check
./tools/deploy-pi.sh pi@raspberrypi.local
```

Le Pi doit utiliser Raspberry Pi OS ou Debian avec systemd et disposer de Caddy, de PHP-FPM 8.0 ou supérieur et de l’extension MySQL pour PHP. Installez les paquets manquants si nécessaire. Pour sélectionner une version lorsque plusieurs installations PHP-FPM sont présentes, ajoutez `--php-version 8.4`, en adaptant la version à celle du Pi.

```sh
sudo apt install caddy php-fpm php-mysql php-gd curl
```

Le compte SSH doit pouvoir utiliser `sudo`. Le script utilise l’accès MySQL administrateur local via `sudo mysql` ou la configuration MySQL de `/root/.my.cnf`. Il crée une base et un compte dédiés, avec un mot de passe généré sur le Pi.

Le script copie WordPress, le thème, l’extension, les médias et le contenu local vers `/var/www/hdia.axeyx.com`. Il crée un nouveau `wp-config.php` et adapte les URL avec WP-CLI. Après validation de la configuration Caddy, il installe `/etc/caddy/sites/hdia.caddy`. Il sauvegarde le Caddyfile principal si l’import du répertoire doit être ajouté et s’arrête si une installation HDIA existe déjà sur le Pi. [Remplacement des URL avec WP-CLI](https://developer.wordpress.org/cli/commands/search-replace/)

Le CNAME doit aboutir à l’adresse publique qui dessert le Pi. Pour que Caddy obtienne le certificat, les ports TCP 80 et 443 doivent être joignables depuis Internet et arriver sur Caddy. [Conditions de l’HTTPS automatique de Caddy](https://caddyserver.com/docs/automatic-https#hostname-requirements)

## Préparer une migration WordPress

Les archives `hdia-theme.zip` et `hdia-site.zip` dans `dist/` sont installables depuis l’administration WordPress. Pour conserver le contenu et les modifications, transférez aussi la base WordPress et `wp-content/uploads/` avec votre outil de migration. Lors du changement de domaine, utilisez un remplacement d’URL compatible avec les données sérialisées de WordPress. Vérifiez ensuite les liens des projets, les deux langues et les images sur le nouvel hébergement.

Par défaut, le thème suit la préférence claire ou sombre du système. Le bouton soleil/lune dans la barre supérieure permet de basculer entre les deux modes. Le choix est mémorisé dans le navigateur. Le dossier privé `resources/` est exclu de Git.

Les études de cas s’appuient sur les pages 6, 8, 10 et 12 de la présentation HDIA. Pour Chebika, le descriptif de la page 6 fait référence à la liaison Kairouan Nord–Oueslatia de 225 kV.

## Sources des photos de démo

Les photos de démo ont été redimensionnées et recadrées pour le site.

- Worker doing Metalwork — Joseph Fuller. [Source](https://www.pexels.com/photo/worker-doing-metalwork-5580135/) · [Pexels License](https://www.pexels.com/license/)
- Red Construction Telehandler at Building Site — Timothy Huliselan. [Source](https://www.pexels.com/photo/red-construction-telehandler-at-building-site-34132984/) · [Pexels License](https://www.pexels.com/license/)
- A Man and a Woman with PPE Looking at a Blueprint — Mikael Blomkvist. [Source](https://www.pexels.com/photo/a-man-and-a-woman-with-ppe-s-looking-at-a-blue-print-8961133/) · [Pexels License](https://www.pexels.com/license/)
- Electricity pylons in dry landscape — Gennady Zakharin. [Source](https://unsplash.com/photos/electricity-pylons-in-dry-landscape-6CyZHittbvw) · [Unsplash License](https://unsplash.com/license)
- A large metal tower sitting on top of a dirt field — Bernd Dittrich. [Source](https://unsplash.com/photos/a-large-metal-tower-sitting-on-top-of-a-dirt-field-we4sy4TqcBw) · [Unsplash License](https://unsplash.com/license)
- Switchyard of electric substation — Novoklimov. [Source](https://commons.wikimedia.org/wiki/File:Switchyard_of_electric_substation.jpg) · [CC0 1.0](https://creativecommons.org/publicdomain/zero/1.0/)
- Outdoor power substation — Steve Karg. [Source](https://commons.wikimedia.org/wiki/File:Outdoor_power_substation.jpg) · [Public domain](https://commons.wikimedia.org/wiki/File:Outdoor_power_substation.jpg#Licensing)
- Steel frame structure — Wikideas1. [Source](https://commons.wikimedia.org/wiki/File:Steel_frame_structure.jpg) · [CC0 1.0](https://creativecommons.org/publicdomain/zero/1.0/)
- Industrial metal pipes and valves — Ricardo Gomez Angel. [Source](https://unsplash.com/photos/industrial-metal-pipes-and-valves-41X6FwTwPh4) · [Unsplash License](https://unsplash.com/license)
- Power lines in the Lower Sonoran Field Office — Chris Wonderly / Bureau of Land Management Arizona. [Source](https://commons.wikimedia.org/wiki/File:Power_lines_in_the_Lower_Sonoran_Field_Office_(55125486373).jpg) · [Public Domain Mark 1.0](https://creativecommons.org/publicdomain/mark/1.0/)
- A large metal structure with a sky in the background — Ziph. [Source](https://unsplash.com/photos/a-large-metal-structure-with-a-sky-in-the-background-GM9pSXlZlUU) · [Unsplash License](https://unsplash.com/license)
- Electric towers and power lines in a field — Inzulators Photowork Projects. [Source](https://unsplash.com/photos/electric-towers-and-power-lines-in-a-field-WfOcM61dhx4) · [Unsplash License](https://unsplash.com/license)
- Lattice-transmission-tower — Millepertuis Zhong. [Source](https://commons.wikimedia.org/wiki/File:Lattice-transmission-tower.jpg) · [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/)
- 750 kV Electrical switchyard — Novoklimov. [Source](https://commons.wikimedia.org/wiki/File:750_kV_Electrical_switchyard.jpg) · [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/)
- New Cassel Substation — Metropolitan Transportation Authority. [Source](https://commons.wikimedia.org/wiki/File:New_Cassel_Substation_(51636624849).jpg) · [CC BY 2.0](https://creativecommons.org/licenses/by/2.0/)
