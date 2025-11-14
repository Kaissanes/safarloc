<?php

namespace App\Service;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Dompdf\Dompdf;
use Dompdf\Options;

class EmailService
{
    public function __construct(
        private MailerInterface $mailer
    ) {}

  public function sendReservationConfirmation($reservation, $user): bool
{
    try {
        // VALIDATIONS FORTEs
        if (!$reservation) {
            throw new \Exception("❌ Réservation est NULL");
        }
        if (!$user) {
            throw new \Exception("❌ Utilisateur est NULL");
        }
        
        $userEmail = $user->getEmail();
        if (empty($userEmail)) {
            throw new \Exception("❌ Email utilisateur est VIDE");
        }
        
        // Vérifier les méthodes critiques
        $requiredMethods = ['getNumeroReservation', 'getDateDebut', 'getDateFin', 'getVehicule', 'getPrixTotal'];
        foreach ($requiredMethods as $method) {
            if (!method_exists($reservation, $method)) {
                throw new \Exception("❌ Méthode manquante: {$method}");
            }
        }
        
        // Vérifier les données
        if (empty($reservation->getNumeroReservation())) {
            throw new \Exception("❌ Numéro de réservation vide");
        }
        
        $vehicule = $reservation->getVehicule();
        if (!$vehicule) {
            throw new \Exception("❌ Véhicule non trouvé");
        }
        
        // TEST : D'abord envoyer un email SIMPLE sans PDF
        $testEmail = (new \Symfony\Component\Mime\Email())
            ->from('safaringenieering@gmail.com')
            ->to($userEmail)
            ->subject('TEST - Réservation ' . $reservation->getNumeroReservation())
            ->text('Test sans PDF - Réservation: ' . $reservation->getNumeroReservation());
        
        $this->mailer->send($testEmail);
        
        // Si on arrive ici, l'email simple fonctionne
        // Maintenant essayer avec les PDFs
        
        // Générer les PDFs
        $receiptPdf = $this->generateReceiptPdf($reservation);
        if (empty($receiptPdf)) {
            throw new \Exception("❌ PDF reçu généré VIDE");
        }
        
        $contractPdf = $this->generateContractPdf($reservation);
        if (empty($contractPdf)) {
            throw new \Exception("❌ PDF contrat généré VIDE");
        }
        
        // Email avec PDFs
        $email = (new TemplatedEmail())
            ->from(new Address('safaringenieering@gmail.com', 'Safarloc'))
            ->to(new Address($userEmail, $user->getNomComplet() ?? $userEmail))
            ->subject('Confirmation de votre réservation - ' . $reservation->getNumeroReservation())
            ->html('
                <h1>Confirmation de Réservation</h1>
                <p>Votre réservation <strong>' . $reservation->getNumeroReservation() . '</strong> est confirmée.</p>
                <p>Véhicule: ' . $vehicule->getMarque() . ' ' . $vehicule->getModele() . '</p>
                <p>Merci pour votre confiance !</p>
            ')
            ->attach($receiptPdf, 'reçu-' . $reservation->getNumeroReservation() . '.pdf', 'application/pdf')
            ->attach($contractPdf, 'contrat-' . $reservation->getNumeroReservation() . '.pdf', 'application/pdf');

        $this->mailer->send($email);
        
        return true;
        
    } catch (\Exception $e) {
        // NE PAS retourner false silencieusement - TOUJOURS lancer l'exception
        throw new \Exception("EMAIL SERVICE ERROR: " . $e->getMessage());
    }
}

    public function generateReceiptPdf($reservation): string
    {
        try {
            error_log("   📄 Début génération PDF reçu...");
            
            $options = new Options();
            $options->set('defaultFont', 'Arial');
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isRemoteEnabled', true);

            $dompdf = new Dompdf($options);

            $html = $this->renderReceiptHtml($reservation);
            
            if (empty($html)) {
                error_log("   ❌ HTML vide pour le reçu");
                return '';
            }
            
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            $pdfContent = $dompdf->output();
            error_log("   ✅ PDF reçu généré avec succès");
            return $pdfContent;
            
        } catch (\Exception $e) {
            error_log("   ❌ Erreur génération PDF reçu: " . $e->getMessage());
            return '';
        }
    }

    public function generateContractPdf($reservation): string
    {
        try {
            error_log("   📑 Début génération PDF contrat...");
            
            $options = new Options();
            $options->set('defaultFont', 'Arial');
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isRemoteEnabled', true);

            $dompdf = new Dompdf($options);

            $html = $this->renderContractHtml($reservation);
            
            if (empty($html)) {
                error_log("   ❌ HTML vide pour le contrat");
                return '';
            }
            
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            $pdfContent = $dompdf->output();
            error_log("   ✅ PDF contrat généré avec succès");
            return $pdfContent;
            
        } catch (\Exception $e) {
            error_log("   ❌ Erreur génération PDF contrat: " . $e->getMessage());
            return '';
        }
    }

    private function renderReceiptHtml($reservation): string
    {
        try {
            error_log("     📝 Génération HTML reçu...");
            
            // Calculer la durée correctement
            $dateDebut = $reservation->getDateDebut();
            $dateFin = $reservation->getDateFin();
            
            if (!$dateDebut || !$dateFin) {
                $duree = "Non définie";
            } else {
                $duree = $dateDebut->diff($dateFin)->days;
                // Si c'est la même journée, compter 1 jour
                if ($duree === 0) {
                    $duree = 1;
                }
                $duree = $duree . " jours";
            }
            
            $telephone = $reservation->getUser()->getTelephone() ?: 'Non renseigné';
            $prixTotal = floatval($reservation->getPrixTotal());
            $prixSousTotal = $prixTotal - ($prixTotal * 0.2);
            $tva = $prixTotal * 0.2;

            error_log("     ✅ HTML reçu généré");
            return "
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset='UTF-8'>
                <title>Reçu de réservation - Safarloc</title>
                <style>
                    body { font-family: Arial, sans-serif; margin: 40px; color: #333; line-height: 1.6; }
                    .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #1a56db; padding-bottom: 20px; }
                    .header h1 { color: #1a56db; margin-bottom: 5px; font-size: 28px; }
                    .header p { color: #64748b; font-size: 16px; }
                    .details { background: #f8fafc; padding: 25px; border-radius: 12px; margin: 25px 0; }
                    .detail-item { display: flex; justify-content: space-between; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #e2e8f0; }
                    .detail-item:last-child { border-bottom: none; }
                    .detail-label { color: #64748b; font-weight: 500; }
                    .detail-value { font-weight: 600; color: #1e293b; }
                    .footer { text-align: center; margin-top: 40px; color: #64748b; font-size: 14px; padding-top: 20px; border-top: 1px solid #e2e8f0; }
                    .total { font-size: 20px; font-weight: bold; color: #1a56db; margin-top: 20px; }
                    .thank-you { text-align: center; margin: 30px 0; padding: 25px; background: #f0f9ff; border-radius: 10px; }
                    .section-title { color: #1a56db; font-size: 18px; margin: 25px 0 15px 0; padding-bottom: 10px; border-bottom: 1px solid #1a56db; }
                    .company-info { background: #1e293b; color: white; padding: 20px; border-radius: 10px; margin-top: 30px; }
                </style>
            </head>
            <body>
                <div class='header'>
                    <h1>Safarloc</h1>
                    <p>Reçu de réservation confirmée</p>
                </div>
                
                <div class='thank-you'>
                    <h2 style='color: #059669; margin-bottom: 15px;'>Merci pour votre confiance !</h2>
                    <p style='font-size: 16px; margin: 0;'>Votre réservation a été confirmée et votre paiement a été traité avec succès.</p>
                </div>
                
                <div class='details'>
                    <div class='section-title'>Détails de la réservation</div>
                    <div class='detail-item'>
                        <span class='detail-label'>Numéro de réservation:</span>
                        <span class='detail-value'><strong>" . $reservation->getNumeroReservation() . "</strong></span>
                    </div>
                    <div class='detail-item'>
                        <span class='detail-label'>Date du paiement:</span>
                        <span class='detail-value'>" . (new \DateTime())->format('d/m/Y à H:i') . "</span>
                    </div>
                    <div class='detail-item'>
                        <span class='detail-label'>Client:</span>
                        <span class='detail-value'>" . $reservation->getUser()->getNomComplet() . "</span>
                    </div>
                    <div class='detail-item'>
                        <span class='detail-label'>Email:</span>
                        <span class='detail-value'>" . $reservation->getUser()->getEmail() . "</span>
                    </div>
                    <div class='detail-item'>
                        <span class='detail-label'>Téléphone:</span>
                        <span class='detail-value'>" . $telephone . "</span>
                    </div>
                </div>

                <div class='details'>
                    <div class='section-title'>Détails du véhicule</div>
                    <div class='detail-item'>
                        <span class='detail-label'>Véhicule:</span>
                        <span class='detail-value'>" . $reservation->getVehicule()->getMarque() . " " . $reservation->getVehicule()->getModele() . "</span>
                    </div>
                    <div class='detail-item'>
                        <span class='detail-label'>Immatriculation:</span>
                        <span class='detail-value'>" . $reservation->getVehicule()->getImmatriculation() . "</span>
                    </div>
                    <div class='detail-item'>
                        <span class='detail-label'>Catégorie:</span>
                        <span class='detail-value'>" . $reservation->getVehicule()->getCategory()->getNom() . "</span>
                    </div>
                </div>

                <div class='details'>
                    <div class='section-title'>Période de location</div>
                    <div class='detail-item'>
                        <span class='detail-label'>Début:</span>
                        <span class='detail-value'>" . $reservation->getDateDebut()->format('d/m/Y') . " à " . $reservation->getHeureDebut()->format('H:i') . "</span>
                    </div>
                    <div class='detail-item'>
                        <span class='detail-label'>Fin:</span>
                        <span class='detail-value'>" . $reservation->getDateFin()->format('d/m/Y') . " à " . $reservation->getHeureFin()->format('H:i') . "</span>
                    </div>
                    <div class='detail-item'>
                        <span class='detail-label'>Durée:</span>
                        <span class='detail-value'>" . $duree . "</span>
                    </div>
                    <div class='detail-item'>
                        <span class='detail-label'>Lieu de départ:</span>
                        <span class='detail-value'>" . $reservation->getLieuDepart() . "</span>
                    </div>
                    <div class='detail-item'>
                        <span class='detail-label'>Lieu de retour:</span>
                        <span class='detail-value'>" . $reservation->getLieuRetour() . "</span>
                    </div>
                </div>

                <div class='details'>
                    <div class='section-title'>Détails financiers</div>
                    <div class='detail-item'>
                        <span class='detail-label'>Prix journalier:</span>
                        <span class='detail-value'>" . $reservation->getVehicule()->getPrixJour() . " €</span>
                    </div>
                    <div class='detail-item'>
                        <span class='detail-label'>Sous-total:</span>
                        <span class='detail-value'>" . number_format($prixSousTotal, 2) . " €</span>
                    </div>
                    <div class='detail-item'>
                        <span class='detail-label'>TVA (20%):</span>
                        <span class='detail-value'>" . number_format($tva, 2) . " €</span>
                    </div>
                    <div class='detail-item total'>
                        <span class='detail-label'>Montant total payé:</span>
                        <span class='detail-value'>" . number_format($prixTotal, 2) . " €</span>
                    </div>
                </div>

                <div class='company-info'>
                    <h3 style='color: white; margin-bottom: 15px;'>Safarloc</h3>
                    <p style='margin: 5px 0;'>📞 (+262) 693 49 75 34</p>
                    <p style='margin: 5px 0;'>✉️ contact@safarloc.fr</p>
                    <p style='margin: 5px 0;'>📍

LA REUNION, 9 RUE PIERRE MARINIER, 97438 SAINTE-MARIE</p>
                    <p style='margin: 5px 0;'>Heures d'ouverture : Lun-Sam 8h00-20h00</p>
                </div>
            </body>
            </html>
            ";
            
        } catch (\Exception $e) {
            error_log("     ❌ Erreur génération HTML reçu: " . $e->getMessage());
            return '';
        }
    }

    private function renderContractHtml($reservation): string
{
    try {
        error_log("     📝 Génération HTML contrat...");
        
        // Calculer la durée
        $dateDebut = $reservation->getDateDebut();
        $dateFin = $reservation->getDateFin();
        $dureeJours = $dateDebut->diff($dateFin)->days;
        if ($dureeJours === 0) $dureeJours = 1;
        
        // Données du contrat
        $numeroContrat = $reservation->getNumeroReservation();
        $dateContrat = (new \DateTime())->format('d/m/Y');
        $nomComplet = $reservation->getUser()->getNomComplet();
        $email = $reservation->getUser()->getEmail();
        $telephone = $reservation->getUser()->getTelephone() ?: 'Non renseigné';
        $vehicule = $reservation->getVehicule();
        $marqueModele = $vehicule->getMarque() . ' ' . $vehicule->getModele();
        $immatriculation = $vehicule->getImmatriculation();
        $categorie = $vehicule->getCategory()->getNom();
        $carburant = $vehicule->getTypeCarburant();
        $caution = $vehicule->getCaution() . ' €';
        $prixTotal = $reservation->getPrixTotal() . ' €';
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <title>Contrat de Location - Safarloc</title>
            <style>
                body { 
                    font-family: 'Arial', sans-serif; 
                    margin: 40px; 
                    color: #333; 
                    line-height: 1.6;
                    font-size: 12px;
                }
                .header { 
                    text-align: center; 
                    margin-bottom: 30px; 
                    border-bottom: 3px solid #1a56db; 
                    padding-bottom: 20px; 
                }
                .header h1 { 
                    color: #1a56db; 
                    margin-bottom: 10px; 
                    font-size: 24px;
                    text-transform: uppercase;
                }
                .contract-info {
                    background: #f8fafc;
                    padding: 15px;
                    border: 1px solid #e2e8f0;
                    margin-bottom: 25px;
                    border-radius: 5px;
                }
                .section { 
                    margin: 20px 0; 
                    page-break-inside: avoid;
                }
                .section-title { 
                    color: #1a56db; 
                    font-size: 14px; 
                    margin-bottom: 12px; 
                    padding-bottom: 6px; 
                    border-bottom: 2px solid #1a56db;
                    font-weight: bold;
                    text-transform: uppercase;
                }
                .clause { 
                    margin-bottom: 12px; 
                    text-align: justify;
                }
                .clause-title { 
                    font-weight: bold; 
                    margin-bottom: 5px;
                    color: #1e293b;
                }
                .signature-area { 
                    margin-top: 60px; 
                    border-top: 2px solid #333; 
                    padding-top: 30px;
                    page-break-inside: avoid;
                }
                .signature-line { 
                    margin: 25px 0; 
                }
                .footer { 
                    text-align: center; 
                    margin-top: 40px; 
                    color: #64748b; 
                    font-size: 10px; 
                    font-style: italic;
                    border-top: 1px solid #e2e8f0;
                    padding-top: 15px;
                }
                .article-number {
                    font-weight: bold;
                    color: #1a56db;
                }
                .important {
                    background: #fff3cd;
                    padding: 10px;
                    border: 1px solid #ffeaa7;
                    border-radius: 4px;
                    margin: 10px 0;
                }
                .signature-box {
                    width: 300px;
                    height: 80px;
                    border: 1px solid #333;
                    margin-top: 60px;
                }
            </style>
        </head>
        <body>
            <div class='header'>
                <h1>CONTRAT DE LOCATION DE VÉHICULE</h1>
                <p><strong>Numéro de contrat : </strong> {$numeroContrat}</p>
                <p><strong>Date du contrat : </strong> {$dateContrat}</p>
            </div>

            <div class='contract-info'>
                <p><strong>Entre les soussignés :</strong></p>
                <p><strong>LA SOCIÉTÉ SAFARLOC</strong>, Société par actions simplifiée au capital de 50 000 €, 
                immatriculée au RCS de Paris sous le numéro 123 456 789, dont le siège social est situé 
                123 Avenue de la Location, 75000 Paris, représentée par Monsieur Ahmed KAISSANE, 
                en sa qualité de Gérant,</p>
                <p>Ci-après dénommée <strong>« LE LOUEUR »</strong>,</p>
                <br>
                <p><strong>ET</strong></p>
                <br>
                <p><strong>{$nomComplet}</strong>,</p>
                <p>Demeurant à l'adresse email : {$email},</p>
                <p>Téléphone : {$telephone},</p>
                <p>Ci-après dénommé <strong>« LE LOCATAIRE »</strong>,</p>
            </div>

            <div class='section'>
                <div class='section-title'>Préambule</div>
                <div class='clause'>
                    Le présent contrat a pour objet de définir les conditions dans lesquelles le LOUEUR met à disposition du LOCATAIRE le véhicule décrit ci-après, et le LOCATAIRE accepte de prendre ledit véhicule en location aux conditions financières et pour la durée déterminées dans le présent contrat.
                </div>
            </div>

            <div class='section'>
                <div class='section-title'>Article 1 - Objet du contrat</div>
                
                <div class='clause'>
                    <div class='clause-title'><span class='article-number'>1.1.</span> Véhicule loué</div>
                    Le LOUEUR met à disposition du LOCATAIRE le véhicule suivant :
                    <ul>
                        <li><strong>Marque/Modèle :</strong> {$marqueModele}</li>
                        <li><strong>Immatriculation :</strong> {$immatriculation}</li>
                        <li><strong>Catégorie :</strong> {$categorie}</li>
                        <li><strong>Type de carburant :</strong> {$carburant}</li>
                        <li><strong>Numéro de série :</strong> Non communiqué pour des raisons de sécurité</li>
                    </ul>
                </div>
                
                <div class='clause'>
                    <div class='clause-title'><span class='article-number'>1.2.</span> État du véhicule</div>
                    Le LOCATAIRE déclare avoir examiné le véhicule, l'avoir trouvé en bon état de fonctionnement et de propreté, et convenant à l'usage qu'il souhaite en faire. Un état des lieux contradictoire est établi au moment de la remise des clés.
                </div>
            </div>

            <div class='section'>
                <div class='section-title'>Article 2 - Durée et lieu de la location</div>
                
                <div class='clause'>
                    <div class='clause-title'><span class='article-number'>2.1.</span> Période de location</div>
                    La location est consentie pour une durée de <strong>{$dureeJours} jours</strong>, du <strong>{$dateDebut->format('d/m/Y')} à {$dateDebut->format('H:i')}</strong> au <strong>{$dateFin->format('d/m/Y')} à {$dateFin->format('H:i')}</strong>.
                </div>
                
                <div class='clause'>
                    <div class='clause-title'><span class='article-number'>2.2.</span> Lieux de prise et de restitution</div>
                    <ul>
                        <li><strong>Lieu de prise en charge :</strong> {$reservation->getLieuDepart()}</li>
                        <li><strong>Lieu de restitution :</strong> {$reservation->getLieuRetour()}</li>
                    </ul>
                </div>
                
                <div class='clause'>
                    <div class='clause-title'><span class='article-number'>2.3.</span> Prolongation</div>
                    Toute prolongation de la durée de location devra faire l'objet d'un avenant au présent contrat et d'un paiement complémentaire.
                </div>
            </div>

            <div class='section'>
                <div class='section-title'>Article 3 - Conditions financières</div>
                
                <div class='clause'>
                    <div class='clause-title'><span class='article-number'>3.1.</span> Prix de la location</div>
                    Le montant total de la location s'élève à <strong>{$prixTotal} TTC</strong>, toutes taxes comprises.
                </div>
                
                <div class='clause'>
                    <div class='clause-title'><span class='article-number'>3.2.</span> Caution</div>
                    Une caution de <strong>{$caution}</strong> est exigée. Cette caution sera restituée dans un délai de 7 jours ouvrables après la restitution du véhicule, déduction faite, le cas échéant, des sommes dues au titre des dommages, frais supplémentaires ou amendes.
                </div>
                
                <div class='clause'>
                    <div class='clause-title'><span class='article-number'>3.3.</span> Modalités de paiement</div>
                    Le paiement de la location est exigible intégralement avant la mise à disposition du véhicule. Aucun remboursement ne sera effectué en cas de restitution anticipée du véhicule.
                </div>
            </div>

            <div class='section'>
                <div class='section-title'>Article 4 - Obligations du locataire</div>
                
                <div class='clause'>
                    <div class='clause-title'><span class='article-number'>4.1.</span> Utilisation du véhicule</div>
                    Le LOCATAIRE s'engage à :
                    <ul>
                        <li>Utiliser le véhicule avec le plus grand soin et dans le respect du code de la route</li>
                        <li>Ne pas fumer à l'intérieur du véhicule</li>
                        <li>Ne pas transporter d'animaux sans autorisation préalable</li>
                        <li>Ne pas utiliser le véhicule pour le transport de marchandises dangereuses</li>
                        <li>Ne pas franchir les frontières sans autorisation écrite du LOUEUR</li>
                    </ul>
                </div>
                
                <div class='clause'>
                    <div class='clause-title'><span class='article-number'>4.2.</span> Entretien et réparations</div>
                    Le LOCATAIRE doit vérifier régulièrement les niveaux (huile, liquide de refroidissement, lave-glace) et la pression des pneus. En cas de panne, le LOCATAIRE doit immédiatement contacter le LOUEUR.
                </div>
                
                <div class='clause'>
                    <div class='clause-title'><span class='article-number'>4.3.</span> Restitution</div>
                    Le LOCATAIRE doit restituer le véhicule :
                    <ul>
                        <li>À la date et à l'heure convenues</li>
                        <li>Au lieu de restitution prévu</li>
                        <li>Avec le plein de carburant</li>
                        <li>Dans l'état de propreté initial</li>
                        <li>Avec le kilométrage réel</li>
                    </ul>
                </div>
            </div>

            <div class='section'>
                <div class='section-title'>Article 5 - Assurance et responsabilité</div>
                
                <div class='clause'>
                    <div class='clause-title'><span class='article-number'>5.1.</span> Couverture d'assurance</div>
                    Le véhicule est assuré en responsabilité civile, dommages tous accidents, vol et incendie. Le LOCATAIRE reste responsable du montant de la franchise en cas de sinistre.
                </div>
                
                <div class='clause'>
                    <div class='clause-title'><span class='article-number'>5.2.</span> Exclusions de garantie</div>
                    Ne sont pas couverts par l'assurance : les dommages aux pneus, aux vitres, au fond de caisse, les vols d'accessoires, et les dommages résultant d'une utilisation non conforme.
                </div>
                
                <div class='clause'>
                    <div class='clause-title'><span class='article-number'>5.3.</span> Accidents et sinistres</div>
                    En cas d'accident ou de sinistre, le LOCATAIRE doit établir un constat amiable et le transmettre au LOUEUR dans les 24 heures.
                </div>
            </div>

            <div class='section'>
                <div class='section-title'>Article 6 - Résiliation et sanctions</div>
                
                <div class='clause'>
                    <div class='clause-title'><span class='article-number'>6.1.</span> Retard dans la restitution</div>
                    Tout retard dans la restitution du véhicule donnera lieu à une majoration de 25% du prix journalier par heure de retard, sans préjudice de dommages et intérêts.
                </div>
                
                <div class='clause'>
                    <div class='clause-title'><span class='article-number'>6.2.</span> Manquements</div>
                    En cas de manquement aux obligations du présent contrat, le LOUEUR se réserve le droit de résilier le contrat immédiatement et de reprendre possession du véhicule aux frais du LOCATAIRE.
                </div>
            </div>

            <div class='important'>
                <strong>ATTENTION :</strong> Le non-respect des limitations gériques, le transport de passagers en surnombre ou toute infraction au code de la route engage la responsabilité personnelle du LOCATAIRE et peut entraîner la résiliation immédiate du contrat.
            </div>

            <div class='signature-area'>
                <p>Fait à Paris, le {$dateContrat}</p>
                <p>En deux exemplaires originaux</p>
                
                <div style='display: flex; justify-content: space-between; margin-top: 50px;'>
                    <div style='text-align: center;'>
                        <p>Pour le LOUEUR,</p>
                        <p><strong>SAFARLOC</strong></p>
                        <p>M. Ahmed KAISSANE</p>
                        <p>Gérant</p>
                        <div class='signature-box'></div>
                        <p>Signature précédée de la mention « Lu et approuvé »</p>
                    </div>
                    
                    <div style='text-align: center;'>
                        <p>Pour le LOCATAIRE,</p>
                        <p><strong>{$nomComplet}</strong></p>
                        <div class='signature-box'></div>
                        <p>Signature précédée de la mention « Lu et approuvé »</p>
                    </div>
                </div>
            </div>

            <div class='footer'>
                <p><strong>SAFARLOC</strong> - LA REUNION, 9 RUE PIERRE MARINIER, 97438 SAINTE-MARIE</p>
                <p>📞 (+262) 693 49 75 34 - ✉️ contact@safarloc.fr - 🌐 https://safarloc.com</p>
           
                <p>Ce contrat est généré automatiquement et a valeur contractuelle.</p>
            </div>
        </body>
        </html>
        ";
        
    } catch (\Exception $e) {
        error_log("     ❌ Erreur génération HTML contrat: " . $e->getMessage());
        return '';
    }
}
}