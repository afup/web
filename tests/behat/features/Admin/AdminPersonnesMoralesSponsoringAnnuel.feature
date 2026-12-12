Feature: Administration - Partie Personnes morales - sponsorings

  @reloadDbWithTestData
  Scenario: On gère les sponsorings d'une personne morale
    Given I am logged in as admin and on the Administration
    And I follow "Personnes morales"
    And I check "alsoDisplayInactive"
    And I press "Filtrer"
    When I follow the button of tooltip "Gérer les sponsorings de MyCorp"
    Then I should see "Sponsorings de MyCorp"
    # Le sponsoring terminé de la seed.
    And I should see "Argent"
    # Ajout
    When I follow "Ajouter"
    Then I should see "Ajouter un sponsoring de MyCorp"
    When I select "Or" from "sponsoring_annuel[niveau]"
    And I fill in "sponsoring_annuel[dateDebut]" with "2026-01-01"
    And I fill in "sponsoring_annuel[dateFin]" with "2025-12-31"
    And I press "Ajouter"
    Then I should see "La date de fin doit être postérieure ou égale à la date de début."
    When I fill in "sponsoring_annuel[dateFin]" with "2026-12-31"
    And I press "Ajouter"
    Then I should see "Le sponsoring a été ajouté"
    And I should see "Or 01/01/2026 31/12/2026"
    # Modification : le plus récent est en tête de liste.
    When I follow the button of tooltip "Modifier le sponsoring"
    Then I should see "Modifier un sponsoring de MyCorp"
    When I select "Bronze" from "sponsoring_annuel[niveau]"
    And I press "Modifier"
    Then I should see "Le sponsoring a été modifié"
    And I should see "Bronze 01/01/2026 31/12/2026"
    # Suppression
    When I follow the button of tooltip "Supprimer le sponsoring"
    Then I should see "Le sponsoring a été supprimé"
    And I should not see "Bronze"
    And I should see "Argent"

  @reloadDbWithTestData
  Scenario: On saisit les avantages utilisés d'un sponsoring
    Given I am logged in as admin and on the Administration
    And I follow "Personnes morales"
    When I follow the button of tooltip "Gérer les sponsorings de Helios Aerospace"
    # Seed : annonce faite, 2 personnes sur 9, 1 « Notre sponsor présente » sur 4 ; 3 avantages inclus d'office sur 21.
    # L'annuaire n'est pas fait : le profil public de Helios n'a pas de description.
    Then I should see "1 sur 18"
    When I follow the button of tooltip "Saisir les avantages utilisés"
    Then I should see "Avantages utilisés par Helios Aerospace"
    And I should see "Activités du sponsor"
    And I should see "Inclus d'office : Logo en bas des mailings"
    And I should not see a "#avantages_utilises_logo_mailings" element
    And I should not see a "#avantages_utilises_presence_annuaire" element
    And I should see "Disponible"
    And the "avantages_utilises[notre_sponsor_presente]" field should contain "1"
    And the "avantages_utilises[annonce_signature]" checkbox should be checked
    When I fill in "avantages_utilises[notre_sponsor_presente]" with "5"
    And I press "Enregistrer"
    Then I should see "Cette valeur doit être comprise entre 0 et 4."
    When I fill in "avantages_utilises[notre_sponsor_presente]" with "4"
    And I check "avantages_utilises[beta_test]"
    And I check "avantages_utilises[page_sponsors]"
    And I uncheck "avantages_utilises[annonce_signature]"
    And I press "Enregistrer"
    Then I should see "Les avantages utilisés ont été enregistrés"
    And I should see "3 sur 18"

  @reloadDbWithTestData
  Scenario: Un lecteur des membres voit les avantages sans pouvoir les modifier
    Given I am logged-in with the user "lecteurmembres" and the password "lecteurmembres"
    And I follow "Administration"
    And I follow "Personnes morales"
    When I follow the button of tooltip "Gérer les sponsorings de Helios Aerospace"
    Then I should see "1 sur 18"
    And I should not see an "a[href$='/sponsorings/add']" element
    And I should not see a "[data-tooltip='Modifier le sponsoring']" element
    And I should not see a "[data-tooltip='Supprimer le sponsoring']" element
    When I follow the button of tooltip "Voir les avantages utilisés"
    Then I should see "Avantages utilisés par Helios Aerospace"
    And the "avantages_utilises[notre_sponsor_presente]" field should contain "1"
    And I should see a "input[name='avantages_utilises[notre_sponsor_presente]'][disabled]" element
    And I should see a "input[name='avantages_utilises[annonce_signature]'][disabled]" element
    And I should not see an "input[type='submit']" element
    When I follow "Retour"
    Then I should see "Sponsorings de Helios Aerospace"
