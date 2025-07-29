# Dynamic Select Fields with Collection-based Options

This feature allows you to create select fields that dynamically load their options from other collections in your system.

## 🎯 How to Use

### 1. Create a Source Collection (e.g., "Statuses")

First, create a collection that will serve as the source for your select options:

1. Click "Add New Collection" in the sidebar
2. Name it "Statuses" 
3. Add fields like:
   - `name` (text) - for the status label
   - `color` (text) - for status color
   - `description` (text) - for status description

4. Add some records:
   - { name: "Pending", color: "yellow", description: "Awaiting review" }
   - { name: "Approved", color: "green", description: "Ready to proceed" }
   - { name: "Declined", color: "red", description: "Not approved" }

### 2. Create a Target Collection (e.g., "Companies")

Now create the collection that will use the select field:

1. Create a new collection called "Companies"
2. Add basic fields like:
   - `name` (text) - Company name
   - `registration` (text) - Registration number

3. **Add the Collection-based Select Field**:
   - Field Type: "Select"
   - Label: "Status"
   - Source: Choose "Collection Options" (radio button)
   - Source Collection: Select "Statuses" from the dropdown
   - Display Field: Select "name" from the dropdown (this will show status names)
   - *Note: Value is always the record ID - no configuration needed*

### 3. Test the Functionality

1. Go to the Companies collection
2. Click "Add Record"
3. You should see a "Status" dropdown populated with:
   - "Pending"
   - "Approved" 
   - "Declined"

4. Select a status and save the record
5. The form will store the status ID but display the status name

## 🏗️ Technical Details

### API Endpoint
```
GET /api-nodes/node/get-collection-options.php
```

**Parameters:**
- `collectionId` (required): ID of the source collection
- `labelField` (optional): Field to use as option label (default: "name")
- `valueField`: Always "id" (automatically set)

**Response:**
```json
{
  "success": true,
  "data": [
    { "label": "Pending", "value": "1" },
    { "label": "Approved", "value": "2" },
    { "label": "Declined", "value": "3" }
  ],
  "meta": {
    "collectionId": 17,
    "totalRecords": 3,
    "totalOptions": 3,
    "labelField": "name",
    "valueField": "id"
  }
}
```

### Field Configuration
```json
{
  "key": "status",
  "type": "select",
  "label": "Status",
  "source": "collection",
  "sourceCollectionId": 17,
  "labelField": "name",
  "valueField": "id",
  "multiple": false
}
```
*Note: `valueField` is always "id" and doesn't need to be configured in the UI*

## 🔧 Advanced Use Cases

### 1. Multi-Select with Collection Options
- Set `multiple: true` in the field configuration
- Users can select multiple options from the collection
- Values are stored as an array

### 2. Custom Display Fields
- Use any field from the source collection as the display label
- Value is always the record ID (standard relational approach)
- Examples:
  - Display: "Company Name" → Value: Record ID
  - Display: "Full Name" → Value: Record ID
  - Display: "Status with Color" → Value: Record ID

### 3. Cascading Dropdowns (Future Enhancement)
- Province → City relationships
- Category → Subcategory relationships
- Department → Employee relationships

## 🐛 Troubleshooting

### No Options Showing
1. Check that the source collection has records
2. Verify the labelField exists in the source collection records
3. Check browser console for API errors

### Wrong Options Displayed
1. Verify the correct source collection is selected
2. Check that the labelField contains the expected data
3. Ensure the source collection records have valid data

### API Errors
1. Check that the collection ID exists in the database
2. Verify database connection in PHP
3. Check CORS settings if calling from different domain

## 📊 Performance Considerations

- Collection options are cached per field in the form component
- Options are loaded asynchronously when the form opens
- Large collections (>1000 records) may need pagination (future enhancement)

## 🚀 Future Enhancements

1. **Search/Filter in Dropdowns**: Add search functionality for large option lists
2. **Cascading Selects**: Support dependent dropdown relationships
3. **Option Caching**: Cache frequently used options at the application level
4. **Real-time Updates**: Auto-refresh options when source collection changes
5. **Custom Templates**: Allow custom option display templates
