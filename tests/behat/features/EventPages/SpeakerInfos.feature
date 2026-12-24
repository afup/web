Feature: Event > Profil speaker

  @reloadDbWithTestData
  Scenario: Accès à la page
    Given I go to "/event/forum/speaker-infos"
    When I follow "Connect as agallou"
    Then I should see "Votre conférence"
    Then I should see "Nous vous défrayons"

  @reloadDbWithTestData
  Scenario: Saisie des infos
    Given I go to "/event/forum/speaker-infos"
    When I follow "Connect as agallou"
    Then I fill in "speakers_contact[phone_number]" with "0123456789"
    And I press "Enregistrer le contact"
    Then I should see "Informations de contact enregistrées"

    Then I fill in "speakers_diner[will_attend]" with "1"
    Then I fill in "speakers_diner[has_special_diet]" with "1"
    Then I fill in "speakers_diner[special_diet_description]" with "Je suis végétarien"
    And I press "Enregistrer mes préférences pour le restaurant"
    Then I should see "Informations sur votre venue au restaurant des speakers enregistrées"
    And the "speakers_diner_will_attend_0" checkbox should be checked
    And the "speakers_diner_will_attend_1" checkbox should be unchecked
    And the "speakers_diner_has_special_diet_0" checkbox should be unchecked
    And the "speakers_diner_has_special_diet_1" checkbox should be checked
    And I should see "Je suis végétarien"

    When I check "hotel_reservation_nights_0"
    And I press "Enregistrer les nuitées"
    Then I should see "Informations sur votre venue à l'hôtel enregistrées"
    Then the "hotel_reservation_nights_0" checkbox should be checked

    When I attach the file "test_file2.pdf" to "speakers_expenses[files][]"
    And I press "Ajouter des fichiers"
    When I should see "Fichiers ajoutés"
    Then I should see text matching "test_file2-[0-9a-f]{12}\.pdf"
    When I follow "test_file2-"
    Then the response status code should be 200
    And the current URL should match "#/event/forum/speaker-infos/files/\d+/test_file2-[0-9a-f]{12}\.pdf$#"
    And the response header "Content-Type" should equal "application/pdf"

  @reloadDbWithTestData
  Scenario: Un speaker peut consulter ses propres justificatifs (fichier manquant => 404, pas 403)
    Given I go to "/event/forum/speaker-infos"
    When I follow "Connect as agallou"
    And I am on "/event/forum/speaker-infos/files/2/facture.pdf"
    Then the response status code should be 404
    # Ceux d'un autre speaker restent interdits, même à un membre de l'équipe AFUP
    When I am on "/event/forum/speaker-infos/files/1/facture.pdf"
    Then the response status code should be 403

  @reloadDbWithTestData
  Scenario: Un utilisateur GitHub sans fiche speaker ne peut pas consulter les justificatifs d'un autre speaker
    Given I go to "/event/forum/speaker-infos"
    When I follow "Connect as userGithub1"
    And I am on "/event/forum/speaker-infos/files/1/facture.pdf"
    Then the response status code should be 403

  Scenario: Un visiteur anonyme est dirigé vers la connexion GitHub
    Given I go to "/event/forum/speaker-infos/files/1/facture.pdf"
    Then I should see "Connect as userGithub1"

  @reloadDbWithTestData
  Scenario: Saisie du hosting sponsor
    Given I go to "/event/forum/speaker-infos"
    When I follow "Connect as agallou"

    When I check "hotel_reservation_nights_4"
    And I press "Enregistrer les nuitées"
    Then I should see "Informations sur votre venue à l'hôtel enregistrées"
    Then the "hotel_reservation_nights_3" checkbox should be checked
    Then the "hotel_reservation_nights_4" checkbox should be checked

  @reloadDbWithTestData
  Scenario: Saisie du travel - pas besoin
    Given I go to "/event/forum/speaker-infos"
    When I follow "Connect as agallou"

    When I check "travel_sponsor_choices_0"
    And I press "Enregistrer le travel sponsor"
    Then I should see "Informations sur vos transports enregistrées "
    Then the "travel_sponsor_choices_0" checkbox should be checked

  @reloadDbWithTestData
  Scenario: Saisie du travel - sponsorisé
    Given I go to "/event/forum/speaker-infos"
    When I follow "Connect as agallou"

    When I check "travel_sponsor_choices_1"
    And I press "Enregistrer le travel sponsor"
    Then I should see "Informations sur vos transports enregistrées "
    Then the "travel_sponsor_choices_1" checkbox should be checked

  @reloadDbWithTestData
  Scenario: Saisie du type de microphone - micro casque
    Given I go to "/event/forum/speaker-infos"
    When I follow "Connect as agallou"

    When I select "headset" from "speakers_microphone[type]"
    And I press "Enregistrer le choix de microphone"
    Then I should see "Préférence de microphone enregistrée"
    Then the "speakers_microphone_type_0" checkbox should be checked

  @reloadDbWithTestData
  Scenario: Saisie du type de microphone - micro à main
    Given I go to "/event/forum/speaker-infos"
    When I follow "Connect as agallou"

    When I select "handheld" from "speakers_microphone[type]"
    And I press "Enregistrer le choix de microphone"
    Then I should see "Préférence de microphone enregistrée"
    Then the "speakers_microphone_type_1" checkbox should be checked
