Feature: Administration - Effacement RGPD d'un compte

  @reloadDbWithTestData
  Scenario: Un super administrateur efface un compte qui a des cotisations
    Given I am logged in as admin and on the Administration
    And I am on "/admin/members/users/edit?id=5"
    When I follow "Effacer le compte (RGPD)"
    Then I should see "Effacer le compte de Personne Paul (RGPD)"
    And I should see "La cotisation est en cours jusqu'au"
    And I should see "La personne a un billet ou une fiche de conférencier pour forum"
    And I should see "Billets d'évènements : 1"
    # mauvaise confirmation
    When I fill in "effacement_compte[dateDemande]" with "2026-01-15"
    And I fill in "effacement_compte[emailConfirmation]" with "autre@example.com"
    And I press "Effacer définitivement le compte"
    Then I should see "L'email saisi n'est pas celui du compte."
    # jeton CSRF invalide
    When I fill in "effacement_compte[emailConfirmation]" with "paul.personne@mycorp.fr"
    And I fill hidden field "effacement_compte[_token]" with "invalide"
    And I press "Effacer définitivement le compte"
    Then I should see "Effacer le compte de Personne Paul (RGPD)"
    And I should see "Le jeton CSRF est invalide"
    # effacement
    When I am on "/admin/members/users/5/effacement"
    And I fill in "effacement_compte[dateDemande]" with "2026-01-15"
    And I fill in "effacement_compte[emailConfirmation]" with "paul.personne@mycorp.fr"
    And I press "Effacer définitivement le compte"
    Then I should see "Le compte 5 a été effacé."
    And I should see "Effacements RGPD"
    And I should see "15/01/2026"
    And I should see "Admin Admin (1)"
    And I should see "Slack : désactiver le compte"
    And I should not see "paul.personne@mycorp.fr"
    # le compte n'est plus listé ni gérable
    When I go to "/admin/members/users?filter=paul&alsoDisplayInactive=1"
    Then I should see "Aucune personne physique"
    When I go to "/admin/members/users/edit?id=5"
    Then the response status code should be 403
    When I go to "/admin/members/users/5/effacement"
    Then the response status code should be 404
    When I go to "/admin/logs"
    Then I should see "Effacement RGPD de la personne physique 5"
    # la connexion n'est plus possible
    When I am on "/logout"
    And I am on "/login"
    And I fill in "utilisateur" with "paul"
    And I fill in "mot_de_passe" with "paul"
    And I press "Se connecter"
    Then I should not see "Espace membre"
    And I should see "Email ou nom d'utilisateur"

  @reloadDbWithTestData
  Scenario: Les conférences d'une personne effacée restent en ligne sans son nom
    Given I am on "/talks/speakers/john-doe"
    Then the response status code should be 200
    # le compte 5 devient celui du conférencier
    Given I am logged in as admin and on the Administration
    And I am on "/admin/members/users/edit?id=5"
    And I fill in "user_edit[firstname]" with "John"
    And I fill in "user_edit[lastname]" with "Doe"
    And I fill in "user_edit[email]" with "john.do@bar.baz"
    And I fill in "user_edit[address]" with "1 rue du Test"
    And I fill in "user_edit[zipcode]" with "69001"
    And I fill in "user_edit[city]" with "LYON"
    And I press "Modifier"
    When I am on "/admin/members/users/5/effacement"
    Then I should see "Fiches de conférencier : 1"
    And I should see "Fiches de conférencier trouvées"
    And I should see "john.do@bar.baz"
    And I should see "Notez les conférences à relire"
    And I should see "Flux Planète : 0"
    When I fill in "effacement_compte[dateDemande]" with "2026-01-15"
    And I fill in "effacement_compte[emailConfirmation]" with "john.do@bar.baz"
    And I press "Effacer définitivement le compte"
    Then I should see "Le compte 5 a été effacé."
    And I should see "Conférences à relire"
    When I go to "/talks/speakers/john-doe"
    Then the response status code should be 404
    When I go to "/talks/7-cloture-le-futur-de-php"
    Then the response status code should be 200
    And I should see "Speaker ANONYME"
    And I should not see "DOE"
    When I am on "/admin/speaker/"
    Then I should not see "Doe"

  @reloadDbWithTestData
  Scenario: Les flux Planète de la personne sont annoncés puis supprimés
    Given I am logged in as admin and on the Administration
    And I am on "/admin/planete/feeds/edit?id=1"
    And I select "Paul Personne" from "feed_form[userId]"
    And I press "Modifier"
    Then I should see "Le flux a été modifié"
    When I am on "/admin/members/users/5/effacement"
    Then I should see "Le flux Planète « Un super site PHP » (https://afup.org) sera supprimé avec ses articles."
    And I should see "Flux Planète : 1"
    When I fill in "effacement_compte[dateDemande]" with "2026-01-15"
    And I fill in "effacement_compte[emailConfirmation]" with "paul.personne@mycorp.fr"
    And I press "Effacer définitivement le compte"
    Then I should see "Le compte 5 a été effacé."
    When I am on "/admin/planete/feeds"
    Then I should not see "Un super site PHP"

  @reloadDbWithTestData
  Scenario: Avertissement pour la dernière personne à gérer une personne morale
    Given I am logged in as admin
    When I am on "/admin/members/users/3/effacement"
    Then I should see "C'est la dernière personne à gérer le compte de MyCorp"

  @reloadDbWithTestData
  Scenario: Un super administrateur ne peut pas effacer son propre compte
    Given I am logged in as admin
    When I am on "/admin/members/users/edit?id=1"
    Then I should not see "Effacer le compte (RGPD)"
    When I am on "/admin/members/users/1/effacement"
    Then I should see "Vous ne pouvez pas effacer votre propre compte."

  @reloadDbWithTestData
  Scenario: L'effacement est réservé aux super administrateurs
    Given I am logged-in with the user "gestionmembres" and the password "gestionmembres"
    When I am on "/admin/members/users/edit?id=5"
    Then I should not see "Effacer le compte (RGPD)"
    When I go to "/admin/members/users/5/effacement"
    Then the response status code should be 403
    When I go to "/admin/rgpd/effacements"
    Then the response status code should be 403
