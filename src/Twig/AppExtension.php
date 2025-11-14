<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            // Si vous avez besoin de filtres
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('get_equipment_icon', [$this, 'getEquipmentIcon']),
        ];
    }

    public function getEquipmentIcon(string $equipmentName): string
    {
        $icons = [
            'GPS' => 'fas fa-map-marker-alt',
            'Climatisation' => 'fas fa-snowflake',
            'Bluetooth' => 'fas fa-bluetooth',
            'Siège bébé' => 'fas fa-baby',
            'Toit ouvrant' => 'fas fa-car',
            'Caméra de recul' => 'fas fa-camera',
            'Régulateur de vitesse' => 'fas fa-tachometer-alt',
            'Limiteur de vitesse' => 'fas fa-tachometer-alt',
            'Audio USB' => 'fas fa-usb',
            'Audio Bluetooth' => 'fas fa-bluetooth',
            'Cuir' => 'fas fa-chair',
            'Radar de stationnement' => 'fas fa-signal',
            'Ordinateur de bord' => 'fas fa-laptop',
            'Volant réglable' => 'fas fa-cog',
            'Sièges chauffants' => 'fas fa-temperature-high',
            'Détecteur d\'angle mort' => 'fas fa-exclamation-triangle',
            'Aide au stationnement' => 'fas fa-parking',
            'Système de navigation' => 'fas fa-map',
            'Apple CarPlay' => 'fab fa-apple',
            'Android Auto' => 'fab fa-android',
            'WiFi' => 'fas fa-wifi',
            'Chargeur sans fil' => 'fas fa-bolt',
            'Prise 12V' => 'fas fa-plug',
            'Prise USB' => 'fas fa-usb',
            'Rétroviseurs électriques' => 'fas fa-mirror',
            'Vitres électriques' => 'fas fa-window-maximize',
            'Verrouillage centralisé' => 'fas fa-lock',
            'Démarrage sans clé' => 'fas fa-key',
            'Alarme' => 'fas fa-bell',
            'Contrôle de stabilité' => 'fas fa-shield-alt',
            'Contrôle de traction' => 'fas fa-road',
            'Airbags' => 'fas fa-shield-alt',
            'ABS' => 'fas fa-exclamation-triangle',
            'ESP' => 'fas fa-car-crash',
            'Aide au freinage' => 'fas fa-stop',
            'Feux automatiques' => 'fas fa-lightbulb',
            'Essuie-glaces automatiques' => 'fas fa-cloud-rain',
            'Détecteur de pluie' => 'fas fa-cloud-rain',
            'Détecteur de luminosité' => 'fas fa-sun',
            'Régulateur de distance' => 'fas fa-road',
            'Aide au maintien de voie' => 'fas fa-road',
            'Freinage d\'urgence automatique' => 'fas fa-exclamation-triangle',
            'Détection de piétons' => 'fas fa-walking',
            'Détection de fatigue' => 'fas fa-bed',
            'Affichage tête haute' => 'fas fa-projector',
            'Rétroviseur auto-défleurissant' => 'fas fa-mirror',
            'Rétroviseur électrochrome' => 'fas fa-mirror',
        ];

        foreach ($icons as $key => $icon) {
            if (stripos($equipmentName, $key) !== false) {
                return $icon;
            }
        }

        return 'fas fa-check'; // Icône par défaut
    }
}