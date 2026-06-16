# Query Management System - Complete Documentation

## Overview
The Query Management System is an advanced search and filter management feature for the Hospital Management System's complaint module. It enables admins to create, save, execute, and manage complex complaint queries with ease.

**Created:** February 16, 2026  
**Version:** 1.0.0  
**Status:** Production Ready

---

## Features

### 1. **Query Builder**
- **Interactive Form**: Build queries with visual filters
- **Advanced Filtering**: Filter by status, priority, category, date range, urgency score
- **Custom Sorting**: Sort by date, urgency, priority, or ID
- **Real-time Execute**: Execute queries immediately to view results

### 2. **Saved Queries**
- **Save Custom Queries**: Save frequently used search criteria
- **Quick Access**: Sidebar shows recent saved queries
- **Favorites**: Mark queries as favorites for quick access
- **Execution History**: Track query usage and performance

### 3. **Query Templates**
Pre-built query templates for common searches:
- 🔴 **Critical Issues** - All unresolved critical priority complaints
- 🟠 **Unresolved High Priority** - High priority pending complaints
- ⚕️ **Recent Medical Issues** - Medical quality complaints from last 7 days
- ⏰ **SLA Violations** - Complaints exceeding SLA response time
- 📈 **Highly Escalated** - Complaints escalated 2+ times
- 😞 **Patient Rated Low** - Complaints with low satisfaction ratings (≤2)
- ✅ **Resolved This Week** - Successfully closed complaints this week

### 4. **Query Collections**
- **Group Related Queries**: Organize queries into logical collections
- **Shared Collections**: Share collections with other admins
- **Reusable Sets**: Create collections of commonly used queries

### 5. **Execution History & Analytics**
- **Audit Trail**: Log all query executions with timestamp
- **Performance Metrics**: Track query execution time
- **Usage Statistics**: Monitor template and query usage
- **Analytics Dashboard**: View trends in query execution

---

## Database Schema

### New Tables Created

#### 1. `complaint_queries`
Stores saved search queries and filters
```sql
- query_id (INT, PK)
- query_name (VARCHAR 100)
- query_description (TEXT)
- created_by (INT, FK to admin)
- status_filter, priority_filter, category_filter
- date_from, date_to
- urgency_min, urgency_max
- sorting_field, sorting_order
- is_public (BOOLEAN)
- is_favorite (BOOLEAN)
- execution_count (INT)
- last_executed (DATETIME)
```

#### 2. `query_templates`
Pre-built query templates
```sql
- template_id (INT, PK)
- template_name (VARCHAR 100, UNIQUE)
- template_description (TEXT)
- template_category (VARCHAR 50)
- query_config (JSON)
- icon (VARCHAR 50)
- color_tag (VARCHAR 20)
- usage_count (INT)
- is_active (BOOLEAN)
```

#### 3. `query_execution_history`
Audit trail of all query executions
```sql
- execution_id (INT, PK)
- query_id (INT, FK)
- admin_id (INT)
- query_string (TEXT)
- results_count (INT)
- execution_time_ms (DECIMAL 10,2)
- executed_at (DATETIME)
- ip_address (VARCHAR 45)
- user_agent (VARCHAR 255)
```

#### 4. `query_suggestions`
AI-powered query recommendations
```sql
- suggestion_id (INT, PK)
- admin_id (INT)
- suggestion_text (VARCHAR 255)
- query_params (JSON)
- suggested_reason (VARCHAR 100)
- clicked_count (INT)
- expires_at (DATETIME)
```

#### 5. `query_collections`
Groups of related queries
```sql
- collection_id (INT, PK)
- collection_name (VARCHAR 100)
- description (TEXT)
- created_by (INT, FK to admin)
- is_shared (BOOLEAN)
```

#### 6. `collection_queries`
M-to-M relationship between collections and queries
```sql
- collection_query_id (INT, PK)
- collection_id (INT, FK)
- query_id (INT, FK)
- display_order (INT)
```

---

## API Endpoints

### Query Management API: `query_management_api.php`

#### Saved Queries

**1. Save Query**
```php
POST /query_management_api.php?action=save_query
Parameters:
  - query_name (string, required)
  - query_description (string)
  - status_filter (string)
  - priority_filter (string)
  - category_filter (string)
  - date_from (date)
  - date_to (date)
  - urgency_min (int, 0-100)
  - urgency_max (int, 0-100)
  - sorting_field (string)
  - sorting_order (string: ASC|DESC)
  - is_public (int: 0|1)

Response:
{
  "success": true,
  "query_id": 123,
  "query_name": "string"
}
```

**2. Get Saved Queries**
```php
GET /query_management_api.php?action=get_saved_queries&include_public=1

Response:
{
  "success": true,
  "queries": [
    {
      "query_id": 123,
      "query_name": "string",
      "is_favorite": 0|1,
      "execution_count": int,
      "last_executed": "datetime"
    }
  ],
  "count": int
}
```

**3. Execute Query**
```php
GET /query_management_api.php?action=execute_query&query_id=123&page=1

Response:
{
  "success": true,
  "results": [
    {
      "complaint_id": int,
      "complaint_title": "string",
      "status": "string",
      "priority": "string",
      "urgency_score": int,
      "complaint_date": "datetime"
    }
  ],
  "total": int,
  "page": int,
  "total_pages": int,
  "execution_time_ms": float
}
```

**4. Update Query**
```php
POST /query_management_api.php?action=update_query
Parameters: (same as save_query, plus query_id)

Response:
{
  "success": true,
  "message": "Query updated successfully"
}
```

**5. Delete Query**
```php
POST /query_management_api.php?action=delete_query
Parameters:
  - query_id (int)

Response:
{
  "success": true,
  "message": "Query deleted successfully"
}
```

**6. Toggle Favorite**
```php
POST /query_management_api.php?action=toggle_favorite
Parameters:
  - query_id (int)

Response:
{
  "success": true,
  "is_favorite": 0|1
}
```

#### Templates

**7. Get Templates**
```php
GET /query_management_api.php?action=get_templates

Response:
{
  "success": true,
  "templates": [
    {
      "template_id": int,
      "template_name": "string",
      "template_description": "string",
      "icon": "string",
      "color_tag": "string"
    }
  ]
}
```

**8. Create from Template**
```php
POST /query_management_api.php?action=create_from_template
Parameters:
  - template_id (int)
  - query_name (string)

Response:
{
  "success": true,
  "query_id": int
}
```

#### History & Collections

**9. Get Execution History**
```php
GET /query_management_api.php?action=get_history&limit=50

Response:
{
  "success": true,
  "history": [
    {
      "execution_id": int,
      "query_name": "string",
      "results_count": int,
      "execution_time_ms": float,
      "executed_at": "datetime"
    }
  ]
}
```

**10. Create Collection**
```php
POST /query_management_api.php?action=create_collection
Parameters:
  - collection_name (string)
  - description (string)
  - is_shared (int)

Response:
{
  "success": true,
  "collection_id": int
}
```

**11. Add to Collection**
```php
POST /query_management_api.php?action=add_to_collection
Parameters:
  - collection_id (int)
  - query_id (int)

Response:
{
  "success": true,
  "message": "Query added to collection"
}
```

---

## File Structure

```
complaints/
├── query_management_api.php          # Backend API endpoints
├── query_management_ui.php           # Frontend UI/Dashboard
├── test_query_management.php         # Comprehensive test suite
├── complaint_api.php                 # Existing complaint API (updated)
├── admin_complaints_dashboard.php    # Updated with query manager link
├── complaint_helpers.php             # Existing helpers
└── complaint_details.php             # Existing details page

database/
└── complaint_schema.sql              # Updated with query tables
```

---

## Installation & Setup

### Step 1: Database Migration
Run the updated schema to create new tables:
```sql
-- Execute the updated complaint_schema.sql
-- Or run migrations:
mysql -u root -p hospital_db < database/complaint_schema.sql
```

### Step 2: File Deployment
1. Copy `query_management_api.php` to `complaints/`
2. Copy `query_management_ui.php` to `complaints/`
3. Copy `test_query_management.php` to `complaints/`
4. Update `admin_complaints_dashboard.php` with new navigation link

### Step 3: Verify Installation
Run the test suite:
```bash
php complaints/test_query_management.php
```

Expected output:
```
✓ Passed: 12/12
✗ Failed: 0/12
Success Rate: 100%
✓ All tests passed successfully!
```

---

## Usage Guide

### Creating a New Query

1. **Navigate to Query Manager**: Click "🔍 Query Manager" in the dashboard
2. **Fill in Filters**:
   - Query Name (required)
   - Status, Priority, Category filters
   - Date range (optional)
   - Urgency score range
   - Sorting preferences
3. **Execute**: Click "🔎 Execute Query" to preview results
4. **Save**: Click "💾 Save Query" to save for future use

### Using Query Templates

1. Click "📋 Templates" tab
2. Select a template card
3. Enter a custom name for your query
4. Template is automatically applied and executed

### Managing Favorites

1. Click the star (☆) icon next to a query in the sidebar
2. Favorite queries appear at the top of the list
3. Click again to unfavorite

### Organizing with Collections

1. Create a new collection via API or form
2. Add related queries to the collection
3. Access entire collection quickly for common workflows

---

## Performance Considerations

### Query Execution
- **Indexed Fields**: All filter fields are indexed for fast retrieval
- **Pagination**: Results are limited to 20 per page by default
- **Execution Time**: Typical queries execute in < 100ms

### Caching Opportunities
- Templates are infrequently updated (cache for 1 hour)
- Saved queries can be cached per admin
- Execution history can be archived after 30 days

### Optimization Tips
1. Use specific date ranges to reduce result set
2. Combine multiple filters to narrow results
3. Use templates for common searches (pre-optimized)
4. Archive old execution history regularly

---

## Security Considerations

### Authentication
- ✓ All endpoints check admin authentication
- ✓ Only admins can access query management
- ✓ Users can only modify their own queries

### SQL Injection Prevention
- ✓ All queries use prepared statements
- ✓ Variables are properly bound
- ✓ Input validation on all parameters

### Authorization
- ✓ Query ownership is enforced
- ✓ Public queries require explicit sharing
- ✓ Collections respect ownership

### Audit Trail
- ✓ All query executions are logged
- ✓ IP addresses and timestamps recorded
- ✓ User agent captured for security analysis

---

## Testing

### Running Tests
```bash
cd /path/to/Hospital\ Managment\ System
php complaints/test_query_management.php
```

### Test Coverage
- ✓ Database schema validation (6 new tables)
- ✓ Save/Update/Delete operations
- ✓ Favorite toggling
- ✓ Template loading and usage
- ✓ Execution history logging
- ✓ Query collections
- ✓ Performance benchmarks
- ✓ Input validation & SQL injection prevention

### Test Results Format
```
✓ PASS: Table 'complaint_queries' exists
✓ PASS: Query inserted successfully
✓ PASS: Query ID assigned correctly
✗ FAIL: Some specific test
```

---

## Troubleshooting

### Query Not Saving
**Error**: "Failed to save query"
**Solution**: 
- Verify query name is not empty (max 100 characters)
- Check database connection
- Ensure admin_id is set in session

### Execution History Not Logging
**Error**: History appears empty
**Solution**:
- Verify `query_execution_history` table exists
- Check table permissions
- Clear browser cache and refresh

### Templates Not Loading
**Error**: No templates appear
**Solution**:
- Run database schema to insert default templates
- Verify `query_templates` table has records
- Check `is_active` flag is 1

### Slow Query Execution
**Error**: Queries taking > 1 second
**Solution**:
- Add indexes to filter columns
- Use more specific date ranges
- Check database server resources
- Consider pagination with larger result sets

---

## Future Enhancements

### Phase 2 (Planned)
- [ ] AI-powered query suggestions based on usage
- [ ] Advanced analytics dashboard
- [ ] Query sharing with role-based access
- [ ] Query scheduling (daily/weekly automations)
- [ ] Export to CSV/Excel functionality
- [ ] Query versioning and rollback

### Phase 3 (Roadmap)
- [ ] Natural language query builder
- [ ] Machine learning query optimization
- [ ] Real-time query alerts
- [ ] Mobile app support
- [ ] API key authentication for integrations

---

## Support & Maintenance

### Regular Maintenance Tasks
- Archive old execution history monthly
- Update template icons/descriptions as needed
- Review and optimize slow-running queries
- Monitor database storage for growth

### Contact
For issues or feature requests, contact the development team.

---

## Changelog

### v1.0.0 (February 16, 2026)
- ✓ Initial release
- ✓ Query builder with advanced filters
- ✓ Saved queries with favorites
- ✓ 7 pre-built query templates
- ✓ Execution history and analytics
- ✓ Query collections for organization
- ✓ Comprehensive test suite
- ✓ Full documentation

---

**End of Documentation**
