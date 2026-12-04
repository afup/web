Feature: Administration - Trésorerie - Journal - Justificatifs (JavaScript)

  @reloadDbWithTestData
  @javascript
  Scenario: Déposer un justificatif sur une ligne du journal
    Given I am logged in as admin and on the Administration
    When I am on "/admin/accounting/journal/list?periodId=15"
    Then I should see "PRLV SEPA ONLINE SAS SCW SCALEWAY"
    When I attach the file "test_file1.pdf" to the dropzone of the line "PRLV SEPA ONLINE SAS SCW SCALEWAY"
    Then the line "PRLV SEPA ONLINE SAS SCW SCALEWAY" should have an attachment
