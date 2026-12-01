Feature: Event pages - CFP

  @reloadDbWithTestData
  Scenario: On se crée son profil speaker userGithub1
    Given I am on "/event/forum/cfp"
    Then I should see "Oauth login test"
    When I follow "Connect as userGithub1"
    Then I should see "CFP: forum"
    And I should see "Mon espace conférencier"
    And I should see "Vous n'avez pas encore rempli votre profil conférencier."
    When I follow "Mon profil conférencier"
    Then I should see "Photo de profil"
    And I should see "Rédigez votre biographie à la troisième personne"
    And I should see "Choisissez une photo de type portrait"
    Then The "speaker[genre]" field should only contain the follow values '["Ne se prononce pas", "Femme", "Homme", "Non-binaire"]'
    When I fill in "speaker[firstname]" with "Mon prénom"
    And I fill in "speaker[lastname]" with "Mon prénom"
    And I fill in "speaker[email]" with "monemail@provider.fr"
    And I fill in "speaker[biography]" with "Ma biographie"
    And I attach the file "avatar1.png" to "speaker[photoFile]"
    And I press "Sauvegarder"
    Then I should see "Profil sauvegardé."

  Scenario: On crée un profil speaker userGithub2 avec un jpg
    Given I am on "/event/forum/cfp"
    Then I should see "Oauth login test"
    When I follow "Connect as userGithub2"
    Then I should see "CFP: forum"
    And I should see "Mon espace conférencier"
    And I should see "Vous n'avez pas encore rempli votre profil conférencier."
    When I follow "Mon profil conférencier"
    When I fill in "speaker[firstname]" with "Mon prénom jpg"
    And I fill in "speaker[lastname]" with "Mon prénom jpg"
    And I fill in "speaker[email]" with "monjpg@example.com"
    And I fill in "speaker[biography]" with "Ma biographie"
    And I attach the file "avatar1.jpg" to "speaker[photoFile]"
    And I press "Sauvegarder"
    Then I should see "Profil sauvegardé."

  Scenario: Sans proposition on voit un message
    Given I am on "/event/forum/cfp"
    Then I should see "Oauth login test"
    When I follow "Connect as userGithub2"
    Then I should see "Mon espace conférencier"
    When I follow "Voter pour les conférences"
    Then I should see "Les nouvelles conférences à noter"
    And I should see "Il n'y a plus aucune conférence à noter !"

  @clearEmails
  Scenario: On crée une nouvelle proposition en tant que userGithub1 mais on ne peut pas la noter
    Given I am on "/event/forum/cfp"
    Then I should see "Oauth login test"
    When I follow "Connect as userGithub1"
    Then I should see "Mon espace conférencier"
    When I follow "Nouvelle proposition"
    Then I should see "J'accepte le code de conduite et les conditions générales de participation"
    When I fill in "talk[title]" with "Généalogie des poissons rouges"
    And I fill in "talk[abstract]" with "L'histoire des poissons rouges à travers les ages"
    And I fill in "talk[hasAllowedToSharingWithLocalOffices]" with "1"
    And I check "talk[codeOfConduct]"
    And I check "talk[selectionAcknowledgement]"
    # Proposition d'atelier présent
    And I should see "Je propose de faire un atelier"
    And I should see "nous souhaitons proposer des ateliers"
    And I press "Sauvegarder"
    Then I should not see "Cette valeur ne doit pas être vide."
    And I should see "Proposition enregistrée !"
    And I should only receive the following emails:
      | to                      | subject                                                                             |
      | <monemail@provider.fr>  | AFUP - forum - Confirmation de soumission au CFP - Généalogie des poissons rouges  |
    When I am on "/event/forum/cfp"
    Then I should see "Généalogie des poissons rouges"
    When I am on "/event/forum/vote"
    Then I should not see "Généalogie des poissons rouges"

  Scenario: On voit la nouvelle proposition en tant que userGithub2
    Given I am on "/event/forum/cfp"
    Then I should see "Oauth login test"
    When I follow "Connect as userGithub2"
    Then I should see "Mon espace conférencier"
    When I follow "Voter pour les conférences"
    Then I should see "Les nouvelles conférences à noter"
    And I should see "Généalogie des poissons rouges"

  Scenario: Le CFP n'est pas encore ouvert
    Given I am on "/event/afup-day-lyon/cfp"
    Then I should see "Oauth login test"
    When I follow "Connect as userGithub1"
    Then I should see "Mon espace conférencier"
    Then I should see "Mes propositions"
    Then I should not see "Nouvelle proposition"
    Then I should not see "Mon profil conférencier"
    Then I should not see "Modifier"
    Given I am on "/event/passed/cfp/speaker"
    Then I should see "Le CFP est fermé"
    Given I am on "/event/passed/cfp/propose"
    Then I should see "Le CFP est fermé"

  Scenario: Le CFP est terminé
    Given I am on "/event/passed/cfp"
    Then I should see "Oauth login test"
    When I follow "Connect as userGithub1"
    Then I should see "Mon espace conférencier"
    Then I should see "Mes propositions"
    Then I should not see "Nouvelle proposition"
    Then I should not see "Mon profil conférencier"
    Then I should not see "Modifier"
    Given I am on "/event/passed/cfp/speaker"
    Then I should see "Le CFP est fermé"
    Given I am on "/event/passed/cfp/propose"
    Then I should see "Le CFP est fermé"

  Scenario: On vote pour une conférence
    Given I am on "/event/afup-day-lyon/vote"
    Then I should see "Oauth login test"
    When I follow "Connect as userGithub1"
    Then I should see "Une deuxième conf pour voter"
    Then I should see "Une conf pour voter"
    # Vote
    When I fill in "vote5[comment]" with "Ça a l'air super !"
    And I fill hidden field "vote5[vote]" with "4"
    And I press "vote5[save]"
    When I am on "/event/afup-day-lyon/vote"
    Then I should not see "Une deuxième conf pour voter"
    Then I should see "Une conf pour voter"

  @reloadDbWithTestData
  Scenario: Une conférencière d'une édition passée retrouve son profil prérempli, avec sa photo
    Given the speaker photo "avatar1.png" is stored as "3/originals/4.png"
    And I am on "/event/forum/cfp"
    When I follow "Connect as ancien"
    And I follow "Mon profil conférencier"
    Then the "speaker[firstname]" field should contain "Marie"
    And the "speaker[company]" field should contain "Ancienne Société"
    And the response should contain "/uploads/speakers/3/originals/4.png"
    When I press "Sauvegarder"
    Then I should see "Profil sauvegardé."
    And the response should contain "/uploads/speakers/1/originals/"

  @reloadDbWithTestData
  Scenario: Le CFP reprend la fiche créée par l'admin pour la même personne, sans doublon
    Given I am logged in as admin and on the Administration
    And I am on "/admin/speaker/add?eventId=1&from=4"
    When I select "" from "speaker[github_user]"
    And I press "Sauvegarder"
    Then I should see "Le conférencier a été ajouté"
    When I am on "/event/forum/cfp"
    And I follow "Connect as ancien"
    Then I should see "Mon espace conférencier"
    And I should not see "Vous n'avez pas encore rempli votre profil conférencier."
    When I am on "/admin/speaker/personne?id=4"
    Then I should see 2 "#personne-speakers tbody tr" elements
