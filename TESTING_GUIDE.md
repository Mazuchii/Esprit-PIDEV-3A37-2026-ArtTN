# Testing Guide - Pack Filtering by Event Categories

## Prerequisites
- Application compiled and running
- Database connected with events and packs
- Events have categories assigned

## Test Scenarios

### Test 1: Initial Load
**Objective:** Verify that the application loads correctly and displays the filter UI

**Steps:**
1. Launch the application
2. Navigate to the Pack List view

**Expected Results:**
- ✅ ComboBox appears next to "Catalogue des Packs" title
- ✅ ComboBox shows "Toutes les catégories" as default
- ✅ All packs are displayed on load
- ✅ Each pack card shows its event category with 📂 emoji
- ✅ Statistics show total, average, and max price for all packs

---

### Test 2: Category Dropdown
**Objective:** Verify that all event categories load correctly

**Steps:**
1. Click on the ComboBox
2. Observe the dropdown list

**Expected Results:**
- ✅ "Toutes les catégories" option appears first
- ✅ All unique categories from the database appear below
- ✅ Categories are sorted alphabetically
- ✅ No duplicate categories
- ✅ Empty/NULL categories are excluded

---

### Test 3: Filter by Category
**Objective:** Verify that filtering works correctly

**Steps:**
1. Click on the ComboBox
2. Select "Musique" (if available)
3. Observe the pack list

**Expected Results:**
- ✅ Only packs associated with events in "Musique" category appear
- ✅ Statistics update to reflect only filtered packs
- ✅ Each displayed pack shows "📂 Musique" category label
- ✅ All non-Musique packs disappear
- ✅ Transition is smooth and immediate

---

### Test 4: Filter Reset
**Objective:** Verify that resetting the filter shows all packs

**Steps:**
1. Select a specific category (e.g., "Art")
2. Click on the ComboBox
3. Select "Toutes les catégories"

**Expected Results:**
- ✅ All packs reappear
- ✅ Statistics return to showing totals for all packs
- ✅ Packs with all different categories are visible

---

### Test 5: Statistics Update
**Objective:** Verify that statistics dynamically update based on filter

**Steps:**
1. Note the total, average, and max price before filtering
2. Apply a filter to a category with fewer/cheaper packs
3. Observe the statistics

**Expected Results:**
- ✅ "Total Packs" count decreases (if category has fewer packs)
- ✅ "Prix Moyen" may increase or decrease depending on filtered packs
- ✅ "Pack le plus élevé" shows the max price of filtered packs only
- ✅ Values update immediately without page reload

---

### Test 6: Edit Functionality
**Objective:** Verify that edit button works on filtered packs

**Steps:**
1. Apply a category filter
2. Click the edit button (✎) on any pack card

**Expected Results:**
- ✅ Edit form loads with the pack details
- ✅ Event/Category association is maintained
- ✅ Can make changes and save
- ✅ After saving, pack list updates correctly

---

### Test 7: Delete Functionality
**Objective:** Verify that delete button works on filtered packs

**Steps:**
1. Apply a category filter
2. Click the delete button (🗑) on any pack card
3. Confirm deletion in the dialog

**Expected Results:**
- ✅ Confirmation dialog appears
- ✅ Pack is deleted from database
- ✅ Pack list refreshes after deletion
- ✅ Filter is still active
- ✅ Statistics update correctly
- ✅ If last pack in category is deleted, category might disappear from combo (if refresh)

---

### Test 8: Add New Pack
**Objective:** Verify that new packs and categories appear in the filter

**Steps:**
1. Click "+ Nouveau Pack" button
2. Add a new pack with an event in a new category
3. Return to Pack List view

**Expected Results:**
- ✅ New pack appears in the list
- ✅ New category appears in ComboBox dropdown
- ✅ New pack shows correct category label

---

### Test 9: Pack with No Event
**Objective:** Verify handling of packs without associated events

**Steps:**
1. If a pack exists without an event association
2. View the pack card

**Expected Results:**
- ✅ Pack card displays "Sans catégorie" label
- ✅ Label appears in gray color (#95a5a6)
- ✅ Pack is included in "Toutes les catégories" view
- ✅ Pack does not appear when filtering by specific category

---

### Test 10: Multiple Filter Changes
**Objective:** Verify that filter responds correctly to rapid changes

**Steps:**
1. Rapidly click through different categories
2. Change from filter to "Toutes les catégories" multiple times

**Expected Results:**
- ✅ UI updates smoothly
- ✅ Packs list updates without errors
- ✅ Statistics always accurate
- ✅ No UI lag or freezing
- ✅ ComboBox value matches displayed packs

---

### Test 11: Database Failure Handling
**Objective:** Verify graceful handling if database becomes unavailable

**Steps:**
1. Disconnect database while on Pack List
2. Try to change filter

**Expected Results:**
- ✅ Error messages appear in console (not crashing UI)
- ✅ Empty lists display (no exceptions shown to user)
- ✅ Application doesn't freeze or crash

---

### Test 12: Performance with Many Packs
**Objective:** Verify performance with large datasets

**Steps:**
1. With 100+ packs in database
2. Change filters multiple times
3. Monitor response time

**Expected Results:**
- ✅ Filter changes complete within 1 second
- ✅ UI remains responsive
- ✅ No memory leaks visible
- ✅ Caching of events reduces database load

---

## Console Output Checks

During testing, watch for these console messages:

**Good Signs:**
```
✅ No errors related to "categoryFilter"
✅ No "NullPointerException" messages
✅ No SQL syntax errors
✅ "Erreur getAllCategories" absent
✅ "Erreur getDataByEvenementCategory" absent
```

**Bad Signs:**
```
❌ "The value of fx:id is not set"
❌ "NullPointerException in creerCartePack"
❌ "SQL syntax error"
❌ "No suitable driver found"
❌ "categoryFilter cannot be resolved"
```

---

## Database Verification

### Check 1: Verify Event Categories Exist
```sql
SELECT DISTINCT categorie FROM evenement 
WHERE categorie IS NOT NULL 
ORDER BY categorie;
```
Expected: At least one result

### Check 2: Verify Packs Have Event Links
```sql
SELECT COUNT(*), COUNT(evenement_id), COUNT(id_evenement) 
FROM pack;
```
Expected: evenement_id or id_evenement count > 0

### Check 3: Verify Event-Pack Relationship
```sql
SELECT p.nom, e.categorie 
FROM pack p 
JOIN evenement e ON p.evenement_id = e.id 
LIMIT 5;
```
Expected: Results showing packs with their event categories

---

## Visual Inspection Checklist

- [ ] ComboBox styled appropriately
- [ ] Category label (📂) displays correctly in pack cards
- [ ] Category colors are consistent (purple #8e44ad)
- [ ] "Sans catégorie" label displays correctly in gray
- [ ] ComboBox width sufficient for longest category name
- [ ] No text overlap in UI elements
- [ ] Responsive layout adjusts properly when resizing window
- [ ] Emojis render correctly (📂 symbol)

---

## Performance Benchmarks

| Operation | Expected Time | Status |
|-----------|--------------|--------|
| Load all categories | < 100ms | |
| Load all packs | < 200ms | |
| Change filter | < 500ms | |
| Redraw pack cards | < 1000ms | |
| Delete pack | < 1000ms | |

---

## Sign-off

Once all tests pass, sign off:

```
Tested by: _______________
Date: _______________
Version: _______________
Status: [ ] PASS [ ] FAIL

Notes:
________________________________
```

---

## Troubleshooting Guide

### Issue: ComboBox not showing categories
**Solution:**
1. Verify `EvenementService.getAllCategories()` executes successfully
2. Check database connection
3. Ensure events have non-null categories
4. Check console for SQL errors

### Issue: Filtering doesn't work
**Solution:**
1. Verify `PackService.getDataByEvenementCategory()` returns data
2. Ensure packs have evenement_id set
3. Verify evenement records exist
4. Check for null values in category field

### Issue: Statistics show wrong values
**Solution:**
1. Verify `mettreAJourStats()` is called with filtered list
2. Check that stats calculations are correct
3. Verify pack montant values are valid numbers

### Issue: Event cache errors
**Solution:**
1. Ensure `chargerPacks()` pre-loads all events
2. Check `evenementCache` is initialized
3. Verify `getById()` returns valid Evenement objects


