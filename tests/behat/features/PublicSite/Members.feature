Feature: Site Public - Membres

  @reloadDbWithTestData
  @clearEmails
  Scenario: Liste des entreprises
    Given I am on the homepage
    When I follow "Membres"
    Then I should see "Entreprises adhérentes"
    And I should see "Helios Aerospace"
    # Sans logo, l'entreprise n'apparaît pas dans l'annuaire
    And I should not see "MyCorp"
    When I follow "Helios Aerospace"
    Then I should see "Helios Aerospace"
    Then I should see "L'entreprise"
    Then I should see "Helios Aerospace n'a pas renseigné d'antenne à proximité."

  @reloadDbWithTestData
  Scenario: La fiche d'une entreprise sans logo n'est pas accessible
    Given I am on "/profile/company/1-mycorp"
    Then the response status code should be 404

  @reloadDbWithTestData
  Scenario: Les sponsors en cours sont en tête de l'annuaire, par niveau
    Given I am on "/profile/company"
    # MyCorp, sans logo, n'est pas dans l'annuaire : Helios Aerospace est la seule entreprise, en rubrique Or.
    Then I should see "Sponsors Or Helios Aerospace Sponsor Or"
    And I should not see "Nos entreprises adhérentes"
    When I follow "Helios Aerospace"
    Then I should see "Helios Aerospace Sponsor Or"

  @reloadDbWithTestData
  Scenario: On filtre l'annuaire sur les entreprises qui proposent des formations, puis sur un domaine
    Given I am on "/profile/company"
    Then I should see "Helios Aerospace Sponsor Or Propose des formations"
    And I should not see "Domaine :"
    When I follow "Proposent des formations"
    Then I should see an "a[aria-current='page'][href='/profile/company?formations=1']" element
    And I should see "Sponsors Or Helios Aerospace"
    # Seuls les domaines utilisés par les entreprises de l'annuaire sont proposés.
    And I should see "Domaine : Tous Frameworks PHP Qualité & tests"
    And I should not see "Sécurité"
    When I follow "Qualité & tests"
    Then I should see an "a[aria-current='page'][href='/profile/company?formations=1&domaine=qualite-tests']" element
    And I should see "Helios Aerospace"
    # Un domaine inconnu, ou que plus aucune entreprise n'utilise, est ignoré.
    When I am on "/profile/company?formations=1&domaine=securite"
    Then I should see "Helios Aerospace"

  @reloadDbWithTestData
  Scenario: La fiche d'une entreprise qui propose des formations les présente, avec un lien suivi
    Given I am on "/profile/company/2-helios-aerospace"
    Then I should see "Formations Helios Aerospace propose des formations."
    And I should see "Frameworks PHP"
    And I should see "Qualité & tests"
    And I should see "L'AFUP référence les entreprises adhérentes qui proposent des formations, mais n'est pas responsable de ces formations."
    And I should see an "a[rel~='sponsored']:not([rel~='noreferrer'])[target='_blank'][href='/profile/company/2-helios-aerospace/formations']" element
    When I do not follow redirects
    And I follow "Voir les formations"
    Then the response status code should be 302
    And the response header "Location" should equal "https://formations.helios-aerospace.example/"

  @reloadDbWithTestData
  Scenario: Le lien vers la page formations n'existe pas pour une entreprise qui n'en propose pas
    Given I am logged-in with the user "dayesa" and the password "dayesa"
    And I am on "/member/company/formations"
    When I fill in "formations_entreprise[url]" with ""
    And I uncheck "Frameworks PHP"
    And I uncheck "Qualité & tests"
    And I press "Enregistrer"
    Then I should see "Modifications enregistrées"
    When I am on "/profile/company/2-helios-aerospace/formations"
    Then the response status code should be 404
    # Plus aucune entreprise de l'annuaire ne propose de formations : l'encart de la home reste affiché et mène à un message.
    When I am on the homepage
    Then I should see "Se former avec les entreprises adhérentes"
    When I follow "Voir les formations"
    Then I should see "Aucune entreprise ne propose de formation pour l'instant."
    And I should not see "Helios Aerospace"
    When I follow "Toutes les entreprises"
    Then I should see "Helios Aerospace"
    And I should not see "Proposent des formations"
