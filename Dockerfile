# ============================================================
# Dockerfile : fabrique l'image PHP qui fait tourner Symfony.
# Le "docker-compose.yml" l'utilise pour les services php,
# messagerie et planificateur (même image, commandes différentes).
# ============================================================

# PHP 8.3 en mode FPM (le mode qui parle à nginx), sur Alpine (image légère).
# Symfony 7.4 demande PHP 8.2 minimum : la 8.3 est donc largement suffisante.
FROM php:8.3-fpm-alpine

# Outil qui installe les extensions PHP proprement
COPY --from=ghcr.io/mlocati/php-extension-installer:latest /usr/bin/install-php-extensions /usr/local/bin/

# Extensions dont on a besoin :
#   pdo_mysql : parler à MySQL (Doctrine)
#   redis     : parler à Redis (file d'attente, cache)
#   pcntl     : arrêter proprement les tâches en arrière-plan (Messenger)
#   zip       : Composer en a besoin pour télécharger les paquets
#   intl      : dates, nombres et textes en français
#   gd        : traiter les images envoyées (affiches, photos de cinéma)
RUN install-php-extensions pdo_mysql redis pcntl zip intl gd

# Réglages PHP :
#   - envoi de fichiers jusqu'à 10 Mo (par défaut PHP s'arrête à 2 Mo)
#   - 512 Mo de mémoire : Composer peut être gourmand à l'installation
#   - fuseau horaire de Paris
RUN printf "upload_max_filesize=10M\npost_max_size=12M\nmemory_limit=512M\ndate.timezone=Europe/Paris\n" > /usr/local/etc/php/conf.d/cinemax.ini

# Composer : l'outil qui installe les paquets PHP (Symfony en est fait)
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# git et unzip : Composer s'en sert pour télécharger certains paquets
RUN apk add --no-cache git unzip

WORKDIR /var/www/html
