<?php

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Contract;
use App\Models\ContractMilestone;
use App\Models\Dispute;
use App\Models\Mission;
use App\Models\Quote;
use App\Models\User;

/**
 * Notifications du module Services : missions, devis, contrats, jalons, litiges.
 * Le sujet porte le contexte ; $detail ajoute un motif ou un nom.
 */
class ServiceNotification extends EdlNotification
{
    // Prestataire
    public const INVITED = 'invited';
    public const QUOTE_ACCEPTED = 'quote_accepted';
    public const QUOTE_REJECTED = 'quote_rejected';
    public const REVISION_REQUESTED = 'revision_requested';
    public const MILESTONE_APPROVED = 'milestone_approved';
    public const PAYMENT_DECLARED = 'payment_declared';
    public const MILESTONE_DUE = 'milestone_due';

    // Client
    public const QUOTE_RECEIVED = 'quote_received';
    public const CONTRACT_SIGNED = 'contract_signed';
    public const CONTRACT_DECLINED = 'contract_declined';
    public const DELIVERED = 'delivered';
    public const PAYMENT_CONFIRMED = 'payment_confirmed';
    public const REVIEW_PENDING = 'review_pending';
    public const PROVIDER_ARRIVED = 'provider_arrived';

    // Les deux parties
    public const CONTRACT_COMPLETED = 'contract_completed';
    public const CONTRACT_CANCELLED = 'contract_cancelled';
    public const MESSAGE = 'message';
    public const DISPUTE_OPENED = 'dispute_opened';
    public const DISPUTE_MESSAGE = 'dispute_message';
    public const DISPUTE_RESOLVED = 'dispute_resolved';
    public const DISPUTE_WITHDRAWN = 'dispute_withdrawn';
    public const MISSION_SUSPENDED = 'mission_suspended';

    public function __construct(
        public readonly string $event,
        public readonly Mission|Quote|Contract|ContractMilestone|Dispute $subject,
        public readonly ?string $detail = null,
    ) {}

    public function category(): NotificationCategory
    {
        return NotificationCategory::Services;
    }

    /** Les simples messages restent dans l'application : pas d'e-mail ni de SMS à chaque échange. */
    public function via(object $notifiable): array
    {
        if (in_array($this->event, [self::MESSAGE, self::DISPUTE_MESSAGE], true)) {
            return $notifiable instanceof User ? ['database'] : [];
        }

        return parent::via($notifiable);
    }

    public function title(): string
    {
        $mission = $this->mission()?->title ?? '';
        $contract = $this->contract();

        return match ($this->event) {
            self::INVITED => 'Invitation à proposer un devis : '.$mission,
            self::QUOTE_ACCEPTED => 'Votre devis est retenu : '.$mission,
            self::QUOTE_REJECTED => 'Devis non retenu : '.$mission,
            self::REVISION_REQUESTED => 'Corrections demandées : '.$this->milestoneTitle(),
            self::MILESTONE_APPROVED => 'Jalon validé : '.$this->milestoneTitle(),
            self::PAYMENT_DECLARED => 'Règlement déclaré : '.$this->milestoneTitle(),
            self::MILESTONE_DUE => 'Échéance proche : '.$this->milestoneTitle(),
            self::QUOTE_RECEIVED => 'Nouveau devis : '.$mission,
            self::CONTRACT_SIGNED => 'Contrat signé : '.$contract?->reference,
            self::CONTRACT_DECLINED => 'Contrat refusé par le prestataire : '.$mission,
            self::DELIVERED => 'Livraison à vérifier : '.$this->milestoneTitle(),
            self::PAYMENT_CONFIRMED => 'Règlement reçu : '.$this->milestoneTitle(),
            self::REVIEW_PENDING => 'Livraison en attente de votre validation : '.$this->milestoneTitle(),
            self::PROVIDER_ARRIVED => 'Le prestataire est arrivé : '.$mission,
            self::CONTRACT_COMPLETED => 'Contrat terminé : '.$contract?->reference,
            self::CONTRACT_CANCELLED => 'Contrat annulé : '.$contract?->reference,
            self::MESSAGE => 'Nouveau message : '.$contract?->reference,
            self::DISPUTE_OPENED => 'Litige ouvert : '.$contract?->reference,
            self::DISPUTE_MESSAGE => 'Nouveau message dans le litige '.($this->subject instanceof Dispute ? $this->subject->reference : ''),
            self::DISPUTE_RESOLVED => 'Litige tranché : '.$contract?->reference,
            self::DISPUTE_WITHDRAWN => 'Litige retiré : '.$contract?->reference,
            default => 'Mission suspendue : '.$mission,
        };
    }

    public function body(): string
    {
        $contract = $this->contract();
        $milestone = $this->subject instanceof ContractMilestone ? $this->subject : null;
        $amount = $milestone && $contract ? number_format($milestone->amount, 0, ',', ' ').' '.$contract->currency->value : null;
        $because = $this->detail ? ' : '.$this->detail : '.';

        return match ($this->event) {
            self::INVITED => 'Le client vous invite à étudier sa mission et à proposer un devis.',
            self::QUOTE_ACCEPTED => 'Le client a accepté votre devis et signé le contrat. Relisez-le et signez-le pour démarrer.',
            self::QUOTE_REJECTED => 'Le client a retenu une autre proposition'.$because,
            self::REVISION_REQUESTED => 'Le client demande des corrections'.$because,
            self::MILESTONE_APPROVED => 'Le client a validé votre livraison.',
            self::PAYMENT_DECLARED => "Le client déclare avoir réglé {$amount}. Confirmez la réception quand vous l’avez reçu.",
            self::MILESTONE_DUE => 'Ce jalon arrive à échéance le '.$milestone?->due_on?->format('d/m/Y').'.',
            self::QUOTE_RECEIVED => ($this->detail ?? 'Un prestataire').' vous a envoyé un devis. Comparez les propositions dans votre espace.',
            self::CONTRACT_SIGNED => 'Le prestataire a signé : le contrat est en cours.',
            self::CONTRACT_DECLINED => 'Le prestataire n’a pas signé le contrat'.$because.' La mission est de nouveau ouverte aux devis.',
            self::DELIVERED => 'Le prestataire a livré ce jalon. Vérifiez-le, puis validez ou demandez des corrections motivées.',
            self::PAYMENT_CONFIRMED => "Le prestataire confirme avoir reçu {$amount}.",
            self::REVIEW_PENDING => 'Une livraison attend votre validation depuis plusieurs jours.',
            self::PROVIDER_ARRIVED => 'L’arrivée du prestataire sur le lieu de la mission est enregistrée.',
            self::CONTRACT_COMPLETED => 'Tous les jalons sont validés. Donnez votre avis sur cette collaboration.',
            self::CONTRACT_CANCELLED => 'Le contrat a été annulé'.$because,
            self::MESSAGE => ($this->detail ?? 'L’autre partie').' vous a écrit.',
            self::DISPUTE_OPENED => 'Un litige est ouvert sur ce contrat'.$because.' Les travaux sont suspendus ; l’équipe EDL accompagne les échanges.',
            self::DISPUTE_MESSAGE => 'Un nouveau message a été ajouté au litige.',
            self::DISPUTE_RESOLVED => 'La médiation a rendu sa décision'.$because,
            self::DISPUTE_WITHDRAWN => 'Le litige a été retiré : le contrat reprend.',
            default => 'La modération a suspendu votre mission'.$because,
        };
    }

    public function link(): ?string
    {
        $contract = $this->contract();

        return match (true) {
            $this->subject instanceof Dispute => '/espace/contrats/'.$contract?->public_id.'/litige',
            $contract !== null => '/espace/contrats/'.$contract->public_id,
            $this->event === self::QUOTE_REJECTED => '/espace/prestations/devis',
            $this->event === self::INVITED => '/services/missions/'.$this->mission()?->public_id,
            default => '/espace/missions/'.$this->mission()?->public_id,
        };
    }

    public function meta(): array
    {
        return ['event' => $this->event, 'mission_id' => $this->mission()?->public_id, 'contract_id' => $this->contract()?->public_id];
    }

    private function mission(): ?Mission
    {
        return match (true) {
            $this->subject instanceof Mission => $this->subject,
            $this->subject instanceof Quote => $this->subject->mission,
            default => $this->contract()?->mission,
        };
    }

    private function contract(): ?Contract
    {
        return match (true) {
            $this->subject instanceof Contract => $this->subject,
            $this->subject instanceof ContractMilestone => $this->subject->contract,
            $this->subject instanceof Dispute => $this->subject->contract,
            $this->subject instanceof Quote && $this->event === self::QUOTE_ACCEPTED => $this->subject->contract,
            default => null,
        };
    }

    private function milestoneTitle(): string
    {
        return $this->subject instanceof ContractMilestone ? $this->subject->title : '';
    }
}
