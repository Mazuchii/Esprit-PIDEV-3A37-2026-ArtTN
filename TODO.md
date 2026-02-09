# TODO: Implement Server-Side Validation for Sponsor and Don Forms

## Tasks
- [x] Modify SponsorController.php new() method to use ValidatorInterface for manual entity validation
- [x] Modify DonController.php new() method to use ValidatorInterface for manual entity validation
- [x] Add 'novalidate' attribute to SponsorType.php form builder
- [x] Add 'novalidate' attribute to DonType.php form builder

## Followup Steps
- [ ] Test forms by submitting invalid data to ensure server-side validation works
- [ ] Verify error messages are displayed correctly
