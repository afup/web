Feature: Administration - Membres - Formations

  @reloadDbWithTestData
  Scenario: On gère les domaines de formation
    Given I am logged in as admin and on the Administration
    And I follow "Domaines de formation"
    Then I should see "Domaines de formation"
    And I should see "Architecture & conception ?formations=1&domaine=architecture-conception 0"
    And I should see "Frameworks PHP ?formations=1&domaine=frameworks-php 1"
    # Ajout
    When I follow "Ajouter"
    And I fill in "tag_formation[libelle]" with "Securite"
    And I press "Ajouter"
    Then I should see "Ce domaine de formation existe déjà."
    When I fill in "tag_formation[libelle]" with "Accessibilité"
    And I press "Ajouter"
    Then I should see "Le domaine de formation a été ajouté"
    And I should see "Accessibilité ?formations=1&domaine=accessibilite 0"
    # Renommage : l'adresse de l'annuaire filtré ne change pas.
    When I follow the button of tooltip "Renommer Frameworks PHP"
    And I fill in "tag_formation[libelle]" with "Sécurité"
    And I press "Renommer"
    Then I should see "Ce domaine de formation existe déjà."
    When I fill in "tag_formation[libelle]" with "Frameworks"
    And I press "Renommer"
    Then I should see "Le domaine de formation a été renommé"
    And I should see "Frameworks ?formations=1&domaine=frameworks-php 1"
    # Suppression : confirmation avec le nombre d'entreprises concernées.
    When I follow the button of tooltip "Supprimer Frameworks"
    Then I should see "Supprimer le domaine de formation « Frameworks »"
    And I should see "1 entreprise utilise ce domaine : il leur sera retiré."
    When I press "Supprimer"
    Then I should see "Le domaine de formation a été supprimé"
    And I should not see "frameworks-php"
    When I am on "/profile/company/2-helios-aerospace"
    Then I should see "Qualité & tests"
    And I should not see "Frameworks"

  @reloadDbWithTestData
  Scenario: Les gestionnaires des membres gèrent les domaines de formation
    Given I am logged-in with the user "gestionmembres" and the password "gestionmembres"
    And I am on "/admin/members/formations"
    When I follow "Domaines de formation"
    And I follow "Ajouter"
    And I fill in "tag_formation[libelle]" with "Accessibilité"
    And I press "Ajouter"
    Then I should see "Le domaine de formation a été ajouté"
    And I should see tooltip "Renommer Accessibilité"

  @reloadDbWithTestData
  Scenario: Les domaines de formation sont réservés aux gestionnaires des membres
    Given I am logged-in with the user "lecteurantennes" and the password "lecteurantennes"
    And I am on "/admin/members/tags-formation"
    Then the response status code should be 403

  @reloadDbWithTestData
  Scenario: On consulte les clics et corrige les formations d'une entreprise
    Given I am logged in as admin and on the Administration
    And I follow "Formations"
    Then I should see "Entreprises qui proposent des formations"
    # Seed : 3 clics, dont 2 ces 30 derniers jours.
    And I should see "Helios Aerospace https://formations.helios-aerospace.example/ Frameworks PHP, Qualité & tests Oui 2 3"
    When I follow the button of tooltip "Voir les formations de Helios Aerospace"
    Then I should see "Formations de Helios Aerospace"
    And I should see "Total 3"
    When I fill in "formations_entreprise[url]" with "https://helios-aerospace.example/catalogue"
    # Les libellés des cases du back-office ne sont pas liés aux cases : on les trouve par leur id.
    And I check "formations_entreprise_tags_securite"
    And I press "Enregistrer"
    Then I should see "Les formations ont été enregistrées"
    And the "formations_entreprise[url]" field should contain "https://helios-aerospace.example/catalogue"
    And the "formations_entreprise_tags_securite" checkbox should be checked
    # Le clic d'un robot redirige sans être compté, celui d'un navigateur est compté.
    When I do not follow redirects
    And I am on "/profile/company/2-helios-aerospace/formations"
    Then the response status code should be 302
    And the response header "Location" should equal "https://helios-aerospace.example/catalogue"
    When I browse with the User-Agent "Mozilla/5.0 (X11; Linux x86_64; rv:133.0) Gecko/20100101 Firefox/133.0"
    And I am on "/profile/company/2-helios-aerospace/formations"
    Then the response status code should be 302
    # Seul un GET est un clic : HEAD redirige sans être compté, les autres méthodes sont refusées.
    When I send a "HEAD" request to "/profile/company/2-helios-aerospace/formations"
    Then the response status code should be 302
    When I send a "POST" request to "/profile/company/2-helios-aerospace/formations"
    Then the response status code should be 405
    When I am on "/admin/members/companies/2/formations"
    Then I should see "Total 4"

  @reloadDbWithTestData
  Scenario: Supprimer le dernier domaine d'une entreprise la retire des entreprises qui proposent des formations
    Given I am on "/"
    Then I should see "Se former avec les entreprises adhérentes"
    Given I am logged in as admin and on the Administration
    And I am on "/admin/members/tags-formation"
    When I follow the button of tooltip "Supprimer Qualité & tests"
    Then I should see "1 entreprise utilise ce domaine : il leur sera retiré."
    And I should not see "pas d'autre domaine"
    When I press "Supprimer"
    And I follow the button of tooltip "Supprimer Frameworks PHP"
    Then I should see "Cette entreprise n'a pas d'autre domaine : elle gardera son URL mais n'apparaîtra plus parmi les entreprises qui proposent des formations, jusqu'à ce qu'un domaine soit choisi. Helios Aerospace"
    When I press "Supprimer"
    Then I should see "Le domaine de formation a été supprimé"
    When I am on "/admin/members/formations"
    Then I should see "Aucune entreprise ne propose de formations"
    When I am on "/admin/members/companies/2/formations"
    Then I should see "L'entreprise n'a plus aucun domaine de formation : elle n'apparaît pas parmi celles qui proposent des formations."
    And the "formations_entreprise[url]" field should contain "https://formations.helios-aerospace.example/"
    When I am on "/profile/company/2-helios-aerospace/formations"
    Then the response status code should be 404
    # Plus aucune entreprise ne propose de formations : ni filtre dans l'annuaire, ni lien depuis l'accueil.
    When I am on "/profile/company?formations=1"
    Then I should not see "Proposent des formations"
    When I am on "/"
    Then I should not see "Se former avec les entreprises adhérentes"
    # Le gestionnaire de l'entreprise sait pourquoi elle n'apparaît plus.
    Given I am logged-in with the user "dayesa" and the password "dayesa"
    And I follow "Espace membre"
    Then I should see "Votre entreprise est sponsor de l'AFUP mais n'a pas renseigné ses formations."
    And I should not see "Voir les entreprises qui proposent des formations"
    When I follow "Renseigner les formations"
    Then I should see "Votre entreprise n'a plus aucun domaine de formation : elle n'apparaît plus parmi les entreprises qui proposent des formations."
