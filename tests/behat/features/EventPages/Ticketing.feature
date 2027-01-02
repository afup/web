Feature: Event pages - Ticketing

  @reloadDbWithTestData
  @clearEmails
  Scenario: Achat de billet CB
    Given I am on "/event/forum/tickets"
    Then I should see "Billetterie: forum"
    And I should see "Si vous rencontrez le moindre problème, n'hésitez pas à nous contacter à l'adresse bonjour [@] afup.org."
    # Choix du règlement par CB
    And I select "0" from "purchase[paymentType]"
    Then The "purchase[tickets][0][genre]" field should only contain the follow values '["Ne se prononce pas", "Femme", "Homme", "Non-binaire"]'
    When I fill in "purchase[tickets][0][firstname]" with "Prénom personne 1"
    And I fill in "purchase[tickets][0][lastname]" with "Nom personne 1"
    And I fill in "purchase[tickets][0][email]" with "personne1@yahoo.fr"
    When I should see "Quel est votre mode de transport ?"
    And I select "10" from "purchase[tickets][0][transportMode]"
    And I select "25" from "purchase[tickets][0][transportDistance]"
    And I fill in "purchase[firstname]" with "Prénom facturation"
    And I fill in "purchase[lastname]" with "Nom facturation"
    And I fill in "purchase[address]" with "42 rue de Strasbourg"
    And I fill in "purchase[zipcode]" with "75003"
    And I fill in "purchase[city]" with "PARIS"
    And I fill in "purchase[email]" with "facturationEntreprise@yahoo.fr"
    And I check "purchase[cgv]"
    # Formule Deuxième journée
    And I select "2" from "purchase[tickets][0][ticketEventType]"
    And I press "Confirmer & Payer"
    Then I should see "Paiement de vos billets"
    And I should see "Nous avons bien reçu votre inscription et nous vous en remercions !"
    And I should see "Vous serez redirigé vers notre partenaire paybox afin de procéder au paiement d'un montant de 250€"
    # Bascule vers Paybox
    When I press "Régler par carte"
    # Pour suivre la redirection POST de Paybox
    And I submit the form with name "PAYBOX"
    And I submit the form with id "payment_page_redirect_form"
    When I fill in "NUMERO_CARTE" with "1111222233334444"
    And I select "12" from "MOIS_VALIDITE"
    And I select "{annee_courte}" from "AN_VALIDITE"
    And I fill in "CVVX" with "123"
    And I press "Valider"
    Then I should see "PAIEMENT ACCEPTÉ"
    When I follow "Retour"
    Then I should see "Le paiement de votre commande s'est bien passé, merci."
    # Simuler l'appel de callback Paybox
    And simulate the Paybox callback
    And I should only receive the following emails:
      | to                                                    | subject                |
      | <facturationEntreprise@yahoo.fr>,<tresorier@afup.org> | Facture évènement AFUP |
      | <personne1@yahoo.fr>                                  | [forum] Merci !        |

  @reloadDbWithTestData
  @clearEmails
  Scenario: Un retour de paiement Paybox sans signature est refusé
    Given I am on "/event/forum/tickets/paybox-callback?total=25000&cmd=REF-TEST-008&autorisation=XXXXXX&transaction=600123&status=00000"
    Then the response status code should be 403
    And I should only receive the following emails:
      | to | subject |

  @reloadDbWithTestData
  Scenario: Achat de billet virement
    Given I am on "/event/forum/tickets"
    Then I should see "Billetterie: forum"
    And I should see "Si vous rencontrez le moindre problème, n'hésitez pas à nous contacter à l'adresse bonjour [@] afup.org."
    # Choix du règlement par virement
    And I select "2" from "purchase[paymentType]"
    Then The "purchase[tickets][0][genre]" field should only contain the follow values '["Ne se prononce pas", "Femme", "Homme", "Non-binaire"]'
    When I fill in "purchase[tickets][0][firstname]" with "Prénom personne 1"
    And I fill in "purchase[tickets][0][lastname]" with "Nom personne 1"
    And I fill in "purchase[tickets][0][email]" with "personne1@yahoo.fr"
    And I fill in "purchase[firstname]" with "Prénom facturation"
    And I fill in "purchase[lastname]" with "Nom facturation"
    And I fill in "purchase[address]" with "42 rue de Strasbourg"
    And I fill in "purchase[zipcode]" with "75003"
    And I fill in "purchase[city]" with "PARIS"
    And I fill in "purchase[email]" with "facturationEntreprise@yahoo.fr"
    And I check "purchase[cgv]"
    # Formule Deuxième journée
    And I select "2" from "purchase[tickets][0][ticketEventType]"
    When I press "Confirmer & Payer"
    Then I should see "Paiement de vos billets"
    And I should see "Nous avons bien reçu votre inscription et nous vous en remercions !"
    And I should see "Pour les paiements par virement, merci d'envoyer le virement d'un montant de 250€ aux coordonnées suivantes :"
    And I should see "Pensez à indiquer dans le libellé du virement la référence suivante:"
    # La commande est en attente de règlement et apparaît dans les virements à recevoir
    Given I am logged in as admin and on the Administration
    And I follow "Inscriptions"
    When I fill in "filter" with "Nom personne 1"
    And I press "Filtrer"
    Then I should see "Nom personne 1 Prénom personne 1"
    And I should see "Attente règlement"
    When I follow "Virements en attente"
    Then I should see "Prénom personne 1 Nom personne 1"

  @reloadDbWithTestData
  Scenario: Achat de billet tarif membre
    Given I am logged-in with the user "paul" and the password "paul"
    And I am on "/event/forum/tickets"
    Then I should see "Billetterie: forum"
    # Formule Tarif membre
    And I select "0" from "purchase[tickets][0][ticketEventType]"
    Then The "purchase[tickets][0][genre]" field should only contain the follow values '["Ne se prononce pas", "Femme", "Homme", "Non-binaire"]'
    When I fill in "purchase[tickets][0][firstname]" with "Prénom personne 1"
    And I fill in "purchase[tickets][0][lastname]" with "Nom personne 1"
    And I fill in "purchase[tickets][0][email]" with "paul.personne@mycorp.fr"
    And I fill in "purchase[firstname]" with "Prénom facturation"
    And I fill in "purchase[lastname]" with "Nom facturation"
    And I fill in "purchase[address]" with "42 rue de Strasbourg"
    And I fill in "purchase[zipcode]" with "75003"
    And I fill in "purchase[city]" with "PARIS"
    And I fill in "purchase[email]" with "facturationEntreprise@yahoo.fr"
    And I check "purchase[cgv]"
    When I press "Confirmer & Payer"
    Then I should see "Paiement de vos billets"
    And I should see "Vous serez redirigé vers notre partenaire paybox afin de procéder au paiement d'un montant de 15€"

  @reloadDbWithTestData
  Scenario: Les billets masqués ne comptent pas dans le quota tarif membre d'une personne morale
    # MyCorp : 3 places au tarif membre, aucune déjà prise
    Given I am logged-in with the user "edmonddupont" and the password "edmonddupont"
    And I am on "/event/forum/tickets"
    Then I should see "Billetterie: forum"
    And I select "3" from "purchase[nbPersonnes]"
    # Formule Tarif membre pour les 3 personnes
    And I select "0" from "purchase[tickets][0][ticketEventType]"
    And I fill in "purchase[tickets][0][firstname]" with "Prénom personne 1"
    And I fill in "purchase[tickets][0][lastname]" with "Nom personne 1"
    And I fill in "purchase[tickets][0][email]" with "personne1@mycorp.fr"
    And I select "0" from "purchase[tickets][1][ticketEventType]"
    And I fill in "purchase[tickets][1][firstname]" with "Prénom personne 2"
    And I fill in "purchase[tickets][1][lastname]" with "Nom personne 2"
    And I fill in "purchase[tickets][1][email]" with "personne2@mycorp.fr"
    And I select "0" from "purchase[tickets][2][ticketEventType]"
    And I fill in "purchase[tickets][2][firstname]" with "Prénom personne 3"
    And I fill in "purchase[tickets][2][lastname]" with "Nom personne 3"
    And I fill in "purchase[tickets][2][email]" with "personne3@mycorp.fr"
    # Section de la 4e personne masquée (passage de 4 à 3 personnes) : sa formule reste cochée et est envoyée
    And I select "0" from "purchase[tickets][3][ticketEventType]"
    And I select "2" from "purchase[paymentType]"
    And I fill in "purchase[firstname]" with "Prénom facturation"
    And I fill in "purchase[lastname]" with "Nom facturation"
    And I fill in "purchase[address]" with "42 rue de Strasbourg"
    And I fill in "purchase[zipcode]" with "75003"
    And I fill in "purchase[city]" with "PARIS"
    And I fill in "purchase[email]" with "facturation@mycorp.fr"
    And I check "purchase[cgv]"
    When I press "Confirmer & Payer"
    Then I should not see "You cannot order as many tickets at the discounted rate."
    And I should see "Paiement de vos billets"
    And I should see "Pour les paiements par virement, merci d'envoyer le virement d'un montant de 45€ aux coordonnées suivantes :"

  @reloadDbWithTestData
  Scenario: Refus des emails sans TLD lors de l'achat de billets
    Given I am on "/event/forum/tickets"
    Then I should see "Billetterie: forum"
    And I select "0" from "purchase[paymentType]"
    When I fill in "purchase[tickets][0][firstname]" with "Prénom personne 1"
    And I fill in "purchase[tickets][0][lastname]" with "Nom personne 1"
    # Email de billet sans extension de domaine (pas de TLD)
    And I fill in "purchase[tickets][0][email]" with "personne1@hostname"
    And I fill in "purchase[firstname]" with "Prénom facturation"
    And I fill in "purchase[lastname]" with "Nom facturation"
    And I fill in "purchase[address]" with "42 rue de Strasbourg"
    And I fill in "purchase[zipcode]" with "75003"
    And I fill in "purchase[city]" with "PARIS"
    And I fill in "purchase[email]" with "facturationEntreprise@yahoo.fr"
    And I check "purchase[cgv]"
    When I press "Confirmer & Payer"
    Then I should see "Cette valeur n'est pas une adresse e-mail valide."
    And I should not see "Paiement de vos billets"
